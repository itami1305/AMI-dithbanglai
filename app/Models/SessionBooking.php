<?php

namespace App\Models;

use App\Enums\BookingStatus;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/** Lượt học viên đặt một ca. */
class SessionBooking extends Model
{
    use Auditable;

    protected $fillable = ['training_session_id', 'student_id', 'status', 'status_note', 'reminded_at'];

    protected $attributes = ['status' => 'pending'];

    protected function casts(): array
    {
        return ['status' => BookingStatus::class, 'reminded_at' => 'datetime'];
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(TrainingSession::class, 'training_session_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /** Mọi bản ghi kết quả, cũ trước mới sau. */
    public function results(): HasMany
    {
        return $this->hasMany(BookingResult::class)->orderBy('version');
    }

    /** Bản kết quả đang có hiệu lực. */
    public function latestResult(): HasOne
    {
        return $this->hasOne(BookingResult::class)->ofMany('version', 'max');
    }

    public function review(): HasOne
    {
        return $this->hasOne(SessionReview::class);
    }
}
