<?php

namespace App\Http\Resources\App;

use App\Enums\BookingStatus;
use App\Models\SessionBooking;
use App\Models\SessionReview;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Lượt đặt dưới góc nhìn học viên.
 *
 * @mixin SessionBooking
 */
class BookingResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $deadline = $this->session->starts_at->copy()->subHours($this->session->cancel_hours);

        return [
            'id' => $this->id,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'status_note' => $this->status_note,
            'can_cancel' => in_array($this->status, BookingStatus::ACTIVE, true) && now()->lessThanOrEqualTo($deadline),
            'cancel_before' => $deadline->toIso8601String(),
            'can_review' => self::reviewable($this->resource),
            'session' => new SessionResource($this->session),
            'result' => $this->latestResult ? new ResultResource($this->latestResult) : null,
            'review' => $this->review ? ['stars' => $this->review->stars, 'criteria' => (object) ($this->review->criteria ?? []), 'comment' => $this->review->comment] : null,
        ];
    }

    public static function reviewable(SessionBooking $booking): bool
    {
        return $booking->status === BookingStatus::Completed
            && $booking->review === null
            && $booking->session->ends_at->copy()->addDays(SessionReview::WINDOW_DAYS)->isFuture();
    }
}
