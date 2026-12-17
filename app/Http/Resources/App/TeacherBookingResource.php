<?php

namespace App\Http\Resources\App;

use App\Enums\BookingStatus;
use App\Models\SessionBooking;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Lượt đặt dưới góc nhìn giáo viên.
 *
 * @mixin SessionBooking
 */
class TeacherBookingResource extends JsonResource
{
    /** @param bool|null $started Ca đã bắt đầu chưa; bỏ trống thì lấy từ ca của lượt đặt. */
    public function __construct(SessionBooking $resource, private readonly ?bool $started = null)
    {
        parent::__construct($resource);
    }

    public function toArray(Request $request): array
    {
        $enrollment = $this->student->enrollment;

        return [
            'id' => $this->id,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'student' => [
                'id' => $this->student->id,
                'name' => $this->student->name,
                'license_class' => $enrollment?->license_class_code,
                'course_code' => $enrollment?->course_code,
            ],
            'result' => $this->latestResult ? new ResultResource($this->latestResult) : null,
            'can_record' => in_array($this->status, BookingStatus::RECORDABLE, true) && ($this->started ?? $this->session->starts_at->isPast()),
            'session' => new SessionResource($this->whenLoaded('session')),
            'history' => ResultResource::collection($this->whenLoaded('results')),
        ];
    }
}
