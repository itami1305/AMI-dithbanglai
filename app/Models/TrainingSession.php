<?php

namespace App\Models;

use App\Enums\BookingStatus;
use App\Enums\TrainingType;
use App\Models\Concerns\Auditable;
use Database\Factories\TrainingSessionFactory;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Ca dạy do giáo viên khai. */
class TrainingSession extends Model
{
    /** @use HasFactory<TrainingSessionFactory> */
    use Auditable, HasFactory;

    protected $fillable = ['teacher_id', 'training_vehicle_id', 'type', 'content', 'location', 'starts_at', 'ends_at', 'capacity', 'cancel_hours', 'finished_at', 'cancelled_at'];

    protected function casts(): array
    {
        return ['type' => TrainingType::class, 'starts_at' => 'datetime', 'ends_at' => 'datetime', 'finished_at' => 'datetime', 'cancelled_at' => 'datetime'];
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class);
    }

    /** Xe gắn với ca; không gắn thì dùng xe khai trong hồ sơ giáo viên. */
    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(TrainingVehicle::class, 'training_vehicle_id');
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(SessionBooking::class);
    }

    /** Lượt đặt còn giữ chỗ. */
    public function holdingBookings(): HasMany
    {
        return $this->bookings()->whereIn('status', BookingStatus::HOLDING);
    }

    /** @param Builder<TrainingSession> $query */
    public function scopeNotCancelled(Builder $query): void
    {
        $query->whereNull('cancelled_at');
    }

    /** @param Builder<TrainingSession> $query */
    public function scopeOverlapping(Builder $query, DateTimeInterface $from, DateTimeInterface $to): void
    {
        $query->where('starts_at', '<', $to)->where('ends_at', '>', $from);
    }

    /** upcoming | in_progress | finished | cancelled */
    public function state(): string
    {
        return match (true) {
            $this->cancelled_at !== null => 'cancelled',
            $this->finished_at !== null || $this->ends_at->isPast() => 'finished',
            $this->starts_at->isFuture() => 'upcoming',
            default => 'in_progress',
        };
    }

    public function hours(): float
    {
        return round($this->starts_at->diffInMinutes($this->ends_at) / 60, 1);
    }

    /** Ví dụ "08:00 - 10:00, 17/12/2026", dùng trong thông báo. */
    public function timeLabel(): string
    {
        return $this->starts_at->format('H:i').' - '.$this->ends_at->format('H:i, d/m/Y');
    }
}
