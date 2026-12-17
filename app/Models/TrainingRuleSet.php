<?php

namespace App\Models;

use App\Enums\TrainingProgram;
use App\Enums\TrainingRuleStatus;
use App\Models\Concerns\Auditable;
use App\Services\App\TrainingRules;
use Carbon\CarbonInterface;
use Database\Factories\TrainingRuleSetFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;

/**
 * Bộ quy định khối lượng đào tạo có ngày hiệu lực. Đã ban hành thì khóa: muốn sửa phải nhân bản thành bộ mới.
 *
 * metrics: danh sách chỉ tiêu {key, label, unit, ratio, moto_ratio}; ratio null là chỉ theo dõi.
 * targets: chương trình → chỉ tiêu → khối lượng tối thiểu.
 */
class TrainingRuleSet extends Model
{
    /** @use HasFactory<TrainingRuleSetFactory> */
    use Auditable, HasFactory;

    public const UNITS = ['giờ', 'km'];

    /** Các giới hạn khác ngoài khối lượng. */
    public const LIMITS = [
        'motorcycle_max_days' => 'Số ngày tối đa của khóa mô tô',
        'car_max_days' => 'Số ngày tối đa của khóa ô tô',
        'upgrade_max_days' => 'Số ngày tối đa của khóa nâng hạng',
        'motorcycle_report_days' => 'Hạn báo cáo khóa mô tô (ngày làm việc)',
        'car_report_days' => 'Hạn báo cáo khóa ô tô (ngày làm việc)',
        'session_max_hours' => 'Giờ tối đa của một phiên DAT',
        'day_max_hours' => 'Giờ DAT tối đa trong một ngày',
        'max_average_speed' => 'Cảnh báo khi vận tốc trung bình trên (km/h)',
    ];

    protected $fillable = ['name', 'document_no', 'document_url', 'effective_from', 'status', 'published_at', 'metrics', 'targets', 'limits', 'note'];

    protected $attributes = ['status' => 'draft'];

    protected static function booted(): void
    {
        $guard = function (self $set): void {
            if ($set->getRawOriginal('status') === TrainingRuleStatus::Published->value) {
                throw new LogicException('Bộ quy định đã ban hành không sửa hay xóa được.');
            }
        };
        static::updating($guard);
        static::deleting($guard);
        static::saved(fn () => app(TrainingRules::class)->forget());
        static::deleted(fn () => app(TrainingRules::class)->forget());
    }

    protected function casts(): array
    {
        return [
            'effective_from' => 'date', 'published_at' => 'datetime', 'status' => TrainingRuleStatus::class,
            'metrics' => 'array', 'targets' => 'array', 'limits' => 'array',
        ];
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    public function isDraft(): bool
    {
        return $this->status === TrainingRuleStatus::Draft;
    }

    public function covers(TrainingProgram $program): bool
    {
        return array_filter($this->targets[$program->value] ?? []) !== [];
    }

    /**
     * Định mức của một chương trình theo thứ tự chỉ tiêu, dùng để chụp vào hồ sơ học viên.
     *
     * @return list<array{key: string, label: string, unit: string, law: int|float|null, target: int|float|null, ratio: int|float|null}>
     */
    public function requirements(TrainingProgram $program): array
    {
        $targets = $this->targets[$program->value] ?? [];
        $rows = [];
        foreach ($this->metrics as $metric) {
            $target = $targets[$metric['key']] ?? null;
            $ratio = $metric[$program->isMotorcycle() ? 'moto_ratio' : 'ratio'] ?? null;
            $tracked = ($metric['ratio'] ?? null) === null && ($metric['moto_ratio'] ?? null) === null && ! $program->isMotorcycle();
            if ($target || $tracked) {
                $rows[] = ['key' => $metric['key'], 'label' => $metric['label'], 'unit' => $metric['unit'], 'law' => $target, 'target' => $target, 'ratio' => $target ? $ratio : null];
            }
        }

        return $rows;
    }

    /**
     * Tổng tối thiểu ghi trong Kế hoạch đào tạo (Mẫu số 03); km null khi không quy định.
     *
     * @return array{theory_hours: int|float, practice_hours: int|float, practice_km: int|float|null}
     */
    public function minimum(TrainingProgram $program): array
    {
        $rows = collect($this->requirements($program))->whereNotNull('target');
        $practice = $rows->where('key', '!=', 'theory_hours');

        return [
            'theory_hours' => $rows->where('key', 'theory_hours')->sum('target'),
            'practice_hours' => $practice->where('unit', 'giờ')->sum('target'),
            'practice_km' => $practice->where('unit', 'km')->sum('target') ?: null,
        ];
    }

    /** Tổng thời gian khóa tối đa, gồm cả ôn tập, kiểm tra và nghỉ lễ. */
    public function maxDays(TrainingProgram $program): int
    {
        return (int) $this->limits[$program->group().'_max_days'];
    }

    /** Hạn gửi báo cáo đăng ký khóa. Chưa trừ ngày lễ nên chỉ có thể sớm hơn hạn thật. */
    public function reportDueOn(TrainingProgram $program, CarbonInterface $startsOn): CarbonInterface
    {
        $days = (int) $this->limits[$program->isMotorcycle() ? 'motorcycle_report_days' : 'car_report_days'];

        return $days === 0 ? $startsOn->copy() : $startsOn->copy()->addWeekdays($days);
    }
}
