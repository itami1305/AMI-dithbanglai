<?php

namespace App\Http\Resources\App;

use App\Models\Teacher;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Teacher */
class TeacherResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'phone' => $this->phone,
            'email' => $this->email,
            'position' => $this->position->value,
            'position_label' => $this->position->label(),
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'status_note' => $this->status_note,
            'school' => $this->school->name,
            'license_classes' => $this->license_classes,
            'vehicle_plate' => $this->vehicle_plate,
            'vehicle_type' => $this->vehicle_type,
            'training_ground' => $this->training_ground,
        ];
    }
}
