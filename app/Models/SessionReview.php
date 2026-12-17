<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SessionReview extends Model
{
    use Auditable;

    /** Tiêu chí học viên chấm. */
    public const CRITERIA = ['on_time' => 'Đúng giờ', 'clarity' => 'Dễ hiểu', 'attitude' => 'Thái độ', 'safety' => 'An toàn'];

    /** Số ngày sau buổi học còn được đánh giá. */
    public const WINDOW_DAYS = 7;

    protected $fillable = ['session_booking_id', 'teacher_id', 'stars', 'criteria', 'comment', 'is_hidden', 'is_excluded', 'moderation_note', 'report_reason', 'reported_at'];

    protected function casts(): array
    {
        return ['criteria' => 'array', 'is_hidden' => 'boolean', 'is_excluded' => 'boolean', 'reported_at' => 'datetime'];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(SessionBooking::class, 'session_booking_id');
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class);
    }
}
