<?php

namespace App\Models;

use App\Enums\VehicleStatus;
use App\Models\Concerns\Auditable;
use Carbon\CarbonInterface;
use Database\Factories\TrainingVehicleFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/** Xe tập lái của một trường. */
class TrainingVehicle extends Model
{
    /** @use HasFactory<TrainingVehicleFactory> */
    use Auditable, HasFactory;

    public const TRANSMISSIONS = ['manual' => 'Số sàn', 'automatic' => 'Số tự động'];

    /** Giấy tờ có hạn của xe: cột => tên gọi. */
    public const PAPERS = ['permit_expires_on' => 'Giấy phép xe tập lái', 'inspection_expires_on' => 'Đăng kiểm'];

    /** Còn từ số ngày này trở xuống thì nhắc. */
    public const WARNING_DAYS = 30;

    protected $fillable = ['exam_school_id', 'teacher_id', 'plate', 'name', 'license_class_code', 'transmission', 'status', 'permit_no', 'permit_expires_on', 'inspection_expires_on', 'note'];

    protected $attributes = ['status' => 'active', 'transmission' => 'manual'];

    protected function casts(): array
    {
        return ['status' => VehicleStatus::class, 'permit_expires_on' => 'date', 'inspection_expires_on' => 'date'];
    }

    /** Viết hoa, gộp khoảng trắng để một xe không bị khai hai lần. */
    public static function normalizePlate(string $plate): string
    {
        return Str::upper(Str::squish($plate));
    }

    /** Giáo viên phụ trách. */
    public function teacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class);
    }

    public function sessions(): HasMany
    {
        return $this->hasMany(TrainingSession::class);
    }

    /** @return list<string> giấy tờ hết hạn hoặc sắp hết hạn */
    public function warnings(): array
    {
        return collect(self::PAPERS)->map(function (string $label, string $column): ?string {
            $date = $this->{$column};

            return match (true) {
                $date === null, $date->greaterThan(today()->addDays(self::WARNING_DAYS)) => null,
                $date->lessThan(today()) => "{$label} hết hạn {$date->format('d/m/Y')}",
                default => "{$label} sắp hết hạn {$date->format('d/m/Y')}",
            };
        })->filter()->values()->all();
    }

    /** Giấy tờ đã hết hạn vào ngày này. */
    public function expiredPaperOn(CarbonInterface $day): ?string
    {
        foreach (self::PAPERS as $column => $label) {
            if ($this->{$column}?->lessThan($day->copy()->startOfDay())) {
                return "{$label} của xe {$this->plate} hết hạn ngày {$this->{$column}->format('d/m/Y')}.";
            }
        }

        return null;
    }
}
