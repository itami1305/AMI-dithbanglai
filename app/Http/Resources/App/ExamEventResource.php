<?php

namespace App\Http\Resources\App;

use App\Models\ExamEvent;
use App\Models\ExamRegistration;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin ExamEvent */
class ExamEventResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'starts_at' => $this->starts_at->toIso8601String(),
            'location' => $this->location,
            'school' => $this->school->name,
            'license_class' => $this->license_class_code,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'students' => $this->whenLoaded('registrations', fn () => $this->registrations->map(fn (ExamRegistration $registration): array => [
                'id' => $registration->student->id,
                'name' => $registration->student->name,
                'course_code' => $registration->student->enrollment?->course_code,
            ])),
        ];
    }
}
