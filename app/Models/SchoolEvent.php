<?php

namespace App\Models;

use App\Enums\SchoolEventKind;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Buổi chạy chip hoặc đợt thi tốt nghiệp do trường tổ chức. */
class SchoolEvent extends Model
{
    use Auditable;

    /** Trạng thái suy ra từ ngày giờ và kết quả => [màu, nhãn]. */
    public const STATES = ['upcoming' => ['t-n', 'Sắp diễn ra'], 'waiting' => ['t-w', 'Chờ ghi kết quả'], 'finished' => ['t-ok', 'Hoàn thành'], 'cancelled' => ['t-r', 'Đã hủy']];

    protected $fillable = ['exam_school_id', 'created_by_teacher_id', 'kind', 'name', 'license_class_code', 'starts_at', 'ends_at', 'location', 'capacity', 'vehicle_count', 'note', 'finished_at', 'cancelled_at', 'cancel_reason'];

    protected function casts(): array
    {
        return ['kind' => SchoolEventKind::class, 'starts_at' => 'datetime', 'ends_at' => 'datetime', 'finished_at' => 'datetime', 'cancelled_at' => 'datetime'];
    }

    public function entries(): HasMany
    {
        return $this->hasMany(SchoolEventStudent::class);
    }

    public function state(): string
    {
        return match (true) {
            $this->cancelled_at !== null => 'cancelled',
            $this->finished_at !== null => 'finished',
            $this->starts_at->isFuture() => 'upcoming',
            default => 'waiting',
        };
    }

    /** @param Builder<SchoolEvent> $query */
    public function scopeInState(Builder $query, string $state): void
    {
        match ($state) {
            'cancelled' => $query->whereNotNull('cancelled_at'),
            'finished' => $query->whereNull('cancelled_at')->whereNotNull('finished_at'),
            'upcoming' => $query->whereNull('cancelled_at')->whereNull('finished_at')->where('starts_at', '>', now()),
            'waiting' => $query->whereNull('cancelled_at')->whereNull('finished_at')->where('starts_at', '<=', now()),
        };
    }

    /** Ghi được kết quả từ đúng ngày tổ chức. */
    public function recordable(): bool
    {
        return $this->cancelled_at === null && $this->starts_at->copy()->startOfDay()->isPast();
    }

    public function timeLabel(): string
    {
        return $this->starts_at->format('H:i').' - '.$this->ends_at->format('H:i, d/m/Y');
    }
}
