<?php

namespace App\Http\Controllers\Admin\App;

use App\Enums\TrainingProgram;
use App\Models\Enrollment;
use App\Models\TrainingRuleSet;
use App\Services\App\TrainingRules;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Quy định đào tạo theo ngày hiệu lực: nhân bản, sửa bản nháp, xem trước, ban hành, chuyển học viên. */
class TrainingRuleController extends AppAdminController
{
    private const MOVE_LIMIT = 200;

    public function __construct(private TrainingRules $rules) {}

    public function index(): View
    {
        return $this->tryAction('tải quy định đào tạo', fn () => view('admin.app.training-rules', [
            'sets' => TrainingRuleSet::query()->withCount('enrollments')->orderByDesc('effective_from')->orderByDesc('id')->paginate(20),
            'current' => $this->rules->current(),
            'reviewCount' => $this->rules->needingReview()->count(),
        ]));
    }

    /** Hồ sơ chưa chốt định mức hoặc giữ bộ quy định khác với ngày khai giảng. Chỉ liệt kê, không tự sửa. */
    public function review(): View
    {
        return $this->tryAction('tải hồ sơ cần rà soát', function () {
            $enrollments = $this->rules->needingReview()->with(['student:id,name,phone', 'school:id,name', 'trainingCourse', 'ruleSet'])->orderBy('id')->paginate(20);

            return view('admin.app.training-review', [
                'enrollments' => $enrollments,
                'reasons' => $enrollments->getCollection()->mapWithKeys(fn (Enrollment $enrollment): array => [$enrollment->id => $this->reasons($enrollment)]),
            ]);
        });
    }

    public function edit(TrainingRuleSet $rules): View
    {
        return $this->tryAction('mở quy định đào tạo', function () use ($rules) {
            $previous = $this->rules->previous($rules);
            $expected = $this->rules->expecting($rules);

            return view('admin.app.training-rule-form', [
                'set' => $rules,
                'previous' => $previous,
                'differences' => $this->rules->differences($previous, $rules),
                'affected' => (clone $expected)->count(),
                'expectedIds' => (clone $expected)->pluck('id')->all(),
                'movable' => $rules->isDraft() ? collect() : Enrollment::query()->whereIn('status', ['studying', 'paused'])->whereNotNull('program')->where('training_rule_set_id', '!=', $rules->id)
                    ->with(['student:id,name', 'trainingCourse:id,code,starts_on', 'ruleSet:id,name'])->orderByDesc('id')->limit(self::MOVE_LIMIT)->get(),
            ]);
        });
    }

    public function copy(Request $request, TrainingRuleSet $rules): RedirectResponse
    {
        return $this->tryAction('nhân bản quy định', function () use ($request, $rules) {
            $copy = $this->rules->copy($rules);

            return $this->done($request, 'admin.training-rules.index', [], "Đã tạo bản nháp \"{$copy->name}\". Bấm Sửa để nhập số liệu theo văn bản mới rồi ban hành.");
        });
    }

    public function update(Request $request, TrainingRuleSet $rules): RedirectResponse
    {
        return $this->tryAction('lưu quy định đào tạo', function () use ($request, $rules) {
            $this->assertDraft($rules);
            $rules->update($this->data($request, $rules));

            return $this->back($request, $rules, 'Đã lưu bản nháp.');
        });
    }

    public function publish(Request $request, TrainingRuleSet $rules): RedirectResponse
    {
        return $this->tryAction('ban hành quy định', function () use ($request, $rules) {
            $this->rules->publish($rules);

            return $this->back($request, $rules, "Đã ban hành. Khóa khai giảng từ {$rules->effective_from->format('d/m/Y')} dùng bộ này, hồ sơ cũ giữ nguyên.");
        });
    }

    public function move(Request $request, TrainingRuleSet $rules): RedirectResponse
    {
        return $this->tryAction('chuyển học viên sang bộ quy định', function () use ($request, $rules) {
            $input = $request->validate([
                'enrollments' => ['required', 'array', 'max:'.self::MOVE_LIMIT],
                'enrollments.*' => ['integer'],
                'reason' => ['required', 'string', 'max:255'],
            ], ['enrollments.required' => 'Cần chọn học viên.', 'reason.required' => 'Cần ghi lý do chuyển.']);
            $count = $this->rules->move($rules, array_map('intval', $input['enrollments']), $input['reason']);

            return $this->back($request, $rules, "Đã chuyển {$count} học viên sang bộ này.");
        });
    }

    public function destroy(Request $request, TrainingRuleSet $rules): RedirectResponse
    {
        return $this->tryAction('xóa bản nháp', function () use ($request, $rules) {
            $this->assertDraft($rules);
            $rules->delete();

            return $this->done($request, 'admin.training-rules.index', [], 'Đã xóa bản nháp.');
        });
    }

    private function assertDraft(TrainingRuleSet $rules): void
    {
        if (! $rules->isDraft()) {
            throw ValidationException::withMessages(['app' => 'Bộ quy định đã ban hành nên không sửa được. Hãy nhân bản thành bộ mới.']);
        }
    }

    /** @return list<string> */
    private function reasons(Enrollment $enrollment): array
    {
        if ($enrollment->training_rule_set_id !== null) {
            return ["Khóa khai giảng {$enrollment->trainingCourse->starts_on->format('d/m/Y')} thuộc bộ khác với bộ trong hồ sơ ({$enrollment->ruleSet->name})."];
        }
        $set = $this->rules->on($enrollment->trainingCourse?->starts_on ?? $enrollment->created_at);
        $reasons = ['Chưa chốt chương trình đào tạo nên chưa có định mức theo luật.'];
        foreach ($enrollment->requirements ?? [] as $row) {
            // Chưa biết chương trình nên so với mức thấp nhất của hạng: dưới mức đó thì chắc chắn thiếu.
            $law = collect(TrainingProgram::forClasses([$enrollment->license_class_code]))->map(fn (TrainingProgram $program) => $set->targets[$program->value][$row['key']] ?? null)->filter()->min();
            if ($law && $row['target'] < $law) {
                $reasons[] = $row['label'].' đang đặt '.TrainingRules::number($row['target'])." {$row['unit']}, thấp hơn mức luật từ ".TrainingRules::number($law)." {$row['unit']}.";
            }
        }

        return $reasons;
    }

    /** @return array<string, mixed> */
    private function data(Request $request, TrainingRuleSet $set): array
    {
        $number = ['nullable', 'numeric', 'min:0', 'max:10000'];
        $percent = ['nullable', 'numeric', 'gt:0', 'max:100'];
        $input = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'document_no' => ['required', 'string', 'max:100'],
            'document_url' => ['nullable', 'url:http,https', 'max:500'],
            'effective_from' => ['required', 'date'],
            'note' => ['nullable', 'string', 'max:2000'],
            'metrics' => ['required', 'array', 'max:30'],
            'metrics.*.key' => ['nullable', 'string', 'max:50'],
            'metrics.*.label' => ['nullable', 'string', 'max:60'],
            'metrics.*.unit' => ['required', Rule::in(TrainingRuleSet::UNITS)],
            'metrics.*.ratio' => $percent,
            'metrics.*.moto_ratio' => $percent,
            'limits' => ['required', 'array:'.implode(',', array_keys(TrainingRuleSet::LIMITS))],
            ...array_fill_keys(array_map(fn (string $key): string => "limits.{$key}", array_keys(TrainingRuleSet::LIMITS)), ['required', 'numeric', 'min:0', 'max:1000']),
            'targets' => ['required', 'array:'.implode(',', array_column(TrainingProgram::cases(), 'value'))],
            'targets.*' => ['array'],
            'targets.*.*' => $number,
        ], [
            'required' => 'Cần nhập :attribute.', 'numeric' => ':Attribute phải là số.', 'min' => ':Attribute quá nhỏ.', 'max' => ':Attribute quá lớn.',
            'gt' => ':Attribute phải lớn hơn 0.', 'document_url' => 'Liên kết văn bản phải bắt đầu bằng http hoặc https.',
        ], [
            'name' => 'tên bộ quy định', 'document_no' => 'số văn bản', 'effective_from' => 'ngày hiệu lực', 'targets.*.*' => 'khối lượng tối thiểu',
            'metrics.*.label' => 'tên chỉ tiêu', 'metrics.*.ratio' => 'tỷ lệ ô tô', 'metrics.*.moto_ratio' => 'tỷ lệ mô tô',
        ] + collect(TrainingRuleSet::LIMITS)->mapWithKeys(fn (string $label, string $key): array => ["limits.{$key}" => mb_strtolower($label)])->all());

        $metrics = $this->metrics($input['metrics'], array_column($set->metrics, 'key'));
        $keys = array_column($metrics, 'key');

        return [
            'metrics' => $metrics,
            'limits' => array_map(fn (mixed $value): int|float => $value + 0, $input['limits']),
            'targets' => collect($input['targets'])->map(fn (array $row): array => collect($row)->only($keys)->filter(fn (mixed $value): bool => (float) $value > 0)->map(fn (mixed $value): int|float => $value + 0)->all())->filter()->all(),
        ] + $input;
    }

    /**
     * Bỏ dòng để trống tên, đặt mã cho chỉ tiêu mới. Mã cũ giữ nguyên để khớp số liệu đã ghi.
     *
     * @param  array<int, array<string, mixed>>  $rows
     * @param  list<string>  $known
     * @return list<array{key: string, label: string, unit: string, ratio: int|float|null, moto_ratio: int|float|null}>
     */
    private function metrics(array $rows, array $known): array
    {
        $metrics = [];
        foreach ($rows as $row) {
            if (blank($row['label'] ?? null)) {
                continue;
            }
            $key = in_array($row['key'] ?? null, $known, true) ? $row['key'] : mb_substr(Str::slug($row['label'].' '.$row['unit'], '_'), 0, 50);
            if (isset($metrics[$key])) {
                throw ValidationException::withMessages(['metrics' => "Chỉ tiêu \"{$row['label']}\" bị trùng."]);
            }
            $ratio = fn (string $column): int|float|null => filled($row[$column] ?? null) ? $row[$column] + 0 : null;
            $metrics[$key] = ['key' => $key, 'label' => trim($row['label']), 'unit' => $row['unit'], 'ratio' => $ratio('ratio'), 'moto_ratio' => $ratio('moto_ratio')];
        }

        return array_values($metrics);
    }

    private function back(Request $request, TrainingRuleSet $rules, string $status): RedirectResponse
    {
        return $this->done($request, 'admin.training-rules.edit', ['rules' => $rules], $status);
    }
}
