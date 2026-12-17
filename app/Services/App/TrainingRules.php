<?php

namespace App\Services\App;

use App\Enums\TrainingProgram;
use App\Enums\TrainingRuleStatus;
use App\Models\Enrollment;
use App\Models\TrainingCourse;
use App\Models\TrainingRuleSet;
use App\Support\SystemLog;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;

/**
 * Chọn bộ quy định theo ngày khai giảng và chụp định mức vào hồ sơ.
 * Hồ sơ đã có bản chụp thì giữ nguyên; chỉ đổi khi đổi khóa, đổi chương trình hoặc admin chuyển bộ có lý do.
 */
class TrainingRules
{
    /** @var Collection<int, TrainingRuleSet>|null */
    private ?Collection $published = null;

    public function forget(): void
    {
        $this->published = null;
    }

    /** @return Collection<int, TrainingRuleSet> cũ đến mới */
    public function published(): Collection
    {
        return $this->published ??= TrainingRuleSet::query()->where('status', TrainingRuleStatus::Published)->orderBy('effective_from')->orderBy('id')->get();
    }

    /** Bộ áp dụng cho khóa khai giảng ngày đã cho; trước bộ đầu tiên thì dùng bộ đầu tiên. */
    public function on(CarbonInterface $date): TrainingRuleSet
    {
        $day = $date->toDateString();

        return $this->published()->last(fn (TrainingRuleSet $set): bool => $set->effective_from->toDateString() <= $day)
            ?? $this->published()->first()
            ?? throw new RuntimeException('Chưa có bộ quy định đào tạo nào được ban hành.');
    }

    public function current(): TrainingRuleSet
    {
        return $this->on(today());
    }

    /** Số ngày tối đa cho app nhập khóa: mức rộng nhất trong bộ hiện hành và các bộ sắp hiệu lực, máy chủ kiểm tra lại theo ngày khai giảng. */
    public function widestMaxDays(TrainingProgram $program): int
    {
        $current = $this->current();

        return $this->published()->filter(fn (TrainingRuleSet $set): bool => $set->is($current) || $set->effective_from->isFuture())->max(fn (TrainingRuleSet $set): int => $set->maxDays($program));
    }

    /**
     * Phần chương trình và bản chụp định mức khi lưu ghi danh.
     *
     * @return array<string, mixed> rỗng khi giữ nguyên bản chụp đang có
     */
    public function snapshotFor(?TrainingProgram $program, ?TrainingCourse $course, ?Enrollment $current): array
    {
        if ($program === null) {
            // Chưa chốt chương trình: bỏ bản chụp của chương trình trước, hồ sơ cũ chưa có bản chụp thì giữ nguyên.
            return $current?->program === null ? [] : ['program' => null, 'training_rule_set_id' => null, 'requirements' => null, 'rule_move_reason' => null];
        }
        $sameProgram = $current?->program === $program && $current->training_rule_set_id !== null;
        if ($sameProgram && $current->training_course_id === $course?->id) {
            return [];
        }
        $set = $this->on($course?->starts_on ?? $current?->created_at ?? today());
        if ($sameProgram && $current->training_rule_set_id === $set->id) {
            return [];
        }

        return $this->snapshot($set, $program, $sameProgram ? $current : null) + ['rule_move_reason' => null];
    }

    /**
     * Bản chụp định mức; chỉ tiêu trường đã đặt cao hơn luật cũ được giữ nếu vẫn cao hơn luật mới.
     *
     * @return array{program: TrainingProgram, training_rule_set_id: int, requirements: list<array<string, mixed>>}
     */
    public function snapshot(TrainingRuleSet $set, TrainingProgram $program, ?Enrollment $previous = null): array
    {
        if (! $set->covers($program)) {
            throw ValidationException::withMessages(['program' => "{$set->document_no} chưa có định mức cho {$program->label()}. Bổ sung tại Quy định đào tạo."]);
        }
        $raised = collect($previous?->requirements)->filter(fn (array $row): bool => $row['law'] !== null && $row['target'] > $row['law'])->pluck('target', 'key');

        return [
            'program' => $program,
            'training_rule_set_id' => $set->id,
            'requirements' => array_map(fn (array $row): array => $row['law'] === null ? $row : ['target' => max($row['law'], $raised[$row['key']] ?? 0)] + $row, $set->requirements($program)),
        ];
    }

    /** Bộ đứng ngay trước theo ngày hiệu lực, để so sánh khi ban hành. */
    public function previous(TrainingRuleSet $set): ?TrainingRuleSet
    {
        return $this->published()->last(fn (TrainingRuleSet $other): bool => ! $other->is($set) && $other->effective_from <= $set->effective_from && ($set->isDraft() || $other->effective_from < $set->effective_from || $other->id < $set->id));
    }

    /**
     * Những điểm khác giữa hai bộ, đọc được ngay trên màn hình.
     *
     * @return list<array{group: string, changes: list<string>}>
     */
    public function differences(?TrainingRuleSet $old, TrainingRuleSet $new): array
    {
        if ($old === null) {
            return [];
        }
        $text = fn (int|float|null $value, string $unit = ''): string => $value === null ? 'không có' : trim(self::number($value).' '.$unit);
        $change = fn (string $label, int|float|null $from, int|float|null $to, string $unit = ''): ?string => $from == $to ? null : "{$label}: {$text($from, $unit)} → {$text($to, $unit)}";
        $metrics = collect($new->metrics)->keyBy('key')->union(collect($old->metrics)->keyBy('key'));
        [$oldMetrics, $newMetrics] = [collect($old->metrics)->keyBy('key'), collect($new->metrics)->keyBy('key')];

        $groups = [
            'Tỷ lệ phải đạt' => $metrics->flatMap(fn (array $metric, string $key): array => [
                $change($metric['label'].' (ô tô)', $oldMetrics[$key]['ratio'] ?? null, $newMetrics[$key]['ratio'] ?? null, '%'),
                $change($metric['label'].' (mô tô)', $oldMetrics[$key]['moto_ratio'] ?? null, $newMetrics[$key]['moto_ratio'] ?? null, '%'),
            ]),
            'Giới hạn khác' => collect(TrainingRuleSet::LIMITS)->map(fn (string $label, string $key): ?string => $change($label, $old->limits[$key] ?? null, $new->limits[$key] ?? null)),
        ];
        foreach (TrainingProgram::cases() as $program) {
            $groups[$program->label()] = $metrics->map(fn (array $metric, string $key): ?string => $change($metric['label'], $old->targets[$program->value][$key] ?? null, $new->targets[$program->value][$key] ?? null, $metric['unit']));
        }

        return collect($groups)->map(fn ($changes, string $group): array => ['group' => $group, 'changes' => collect($changes)->filter()->values()->all()])
            ->filter(fn (array $row): bool => $row['changes'] !== [])->values()->all();
    }

    /**
     * Hồ sơ đang học mà khóa khai giảng trong thời gian hiệu lực của bộ này nhưng đang giữ bộ khác. Đã chuyển tay có lý do thì không tính.
     *
     * @return Builder<Enrollment>
     */
    public function expecting(TrainingRuleSet $set): Builder
    {
        $next = $this->published()->first(fn (TrainingRuleSet $other): bool => ! $other->is($set) && ($other->effective_from > $set->effective_from || (! $set->isDraft() && $other->effective_from == $set->effective_from && $other->id > $set->id)));
        $first = $this->published()->first();

        return Enrollment::query()->whereIn('status', ['studying', 'paused'])->whereNotNull('training_rule_set_id')
            ->where('training_rule_set_id', '!=', $set->id ?? 0)->whereNull('rule_move_reason')
            ->whereHas('trainingCourse', fn (Builder $query) => $query
                ->when(! $first?->is($set), fn (Builder $query) => $query->whereDate('starts_on', '>=', $set->effective_from))
                ->when($next, fn (Builder $query) => $query->whereDate('starts_on', '<', $next->effective_from)));
    }

    /**
     * Hồ sơ cần admin xem lại: chưa chốt định mức, hoặc giữ bộ khác với ngày khai giảng.
     *
     * @return Builder<Enrollment>
     */
    public function needingReview(): Builder
    {
        $mismatched = $this->published()->flatMap(fn (TrainingRuleSet $set) => $this->expecting($set)->pluck('id'));

        return Enrollment::query()->where(fn (Builder $query) => $query
            ->where(fn (Builder $query) => $query->whereNull('training_rule_set_id')->whereIn('status', ['studying', 'paused']))
            ->orWhereIn('id', $mismatched));
    }

    /** Nhân bản thành bản nháp để sửa theo luật mới. */
    public function copy(TrainingRuleSet $set): TrainingRuleSet
    {
        return TrainingRuleSet::create([
            'name' => mb_substr('Bản sao: '.$set->name, 0, 150),
            'effective_from' => max(today(), $set->effective_from)->toDateString(),
            'status' => TrainingRuleStatus::Draft,
        ] + $set->only(['document_no', 'document_url', 'metrics', 'targets', 'limits']));
    }

    public function publish(TrainingRuleSet $set): void
    {
        DB::transaction(function () use ($set): void {
            $locked = TrainingRuleSet::query()->lockForUpdate()->findOrFail($set->id);
            if (! $locked->isDraft()) {
                throw ValidationException::withMessages(['app' => 'Bộ quy định này đã được ban hành.']);
            }
            $locked->update(['status' => TrainingRuleStatus::Published, 'published_at' => now()]);
        });
        $set->refresh();
        $this->forget();
    }

    /**
     * Chuyển hồ sơ đang học sang bộ này, luôn kèm lý do.
     *
     * @param  list<int>  $enrollmentIds
     * @return int số hồ sơ đã chuyển
     */
    public function move(TrainingRuleSet $set, array $enrollmentIds, string $reason): int
    {
        if ($set->isDraft()) {
            throw ValidationException::withMessages(['app' => 'Cần ban hành bộ quy định trước khi chuyển học viên.']);
        }

        return DB::transaction(function () use ($set, $enrollmentIds, $reason): int {
            $enrollments = Enrollment::query()->whereKey($enrollmentIds)->whereIn('status', ['studying', 'paused'])->whereNotNull('program')
                ->where('training_rule_set_id', '!=', $set->id)->lockForUpdate()->get();
            $enrollments->each(fn (Enrollment $enrollment) => $enrollment->update($this->snapshot($set, $enrollment->program, $enrollment) + ['rule_move_reason' => $reason]));
            SystemLog::audit('training.rules_moved', ['set_id' => $set->id, 'enrollments' => $enrollments->modelKeys(), 'reason' => $reason]);

            return $enrollments->count();
        });
    }

    public static function number(int|float $value): string
    {
        return rtrim(rtrim(number_format($value, 1, ',', '.'), '0'), ',');
    }
}
