<?php

namespace App\Http\Resources\App;

use App\Models\AppAccount;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin AppAccount */
class AccountResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'role' => $this->role,
            'name' => $this->displayName(),
            'phone' => $this->phone,
            'teacher_status' => $this->teacher?->status->value,
            'teacher_position' => $this->teacher?->position->value,
            'subtitle' => $this->subtitle(),
        ];
    }

    private function subtitle(): string
    {
        if ($this->teacher?->isManager()) {
            return 'GV điều hành • '.$this->teacher->school->name;
        }
        if ($this->teacher) {
            return implode(' • ', array_filter(['Giáo viên dạy', $this->teacher->vehicle_plate ? 'Xe '.$this->teacher->vehicle_plate : null]));
        }
        $enrollment = $this->student?->enrollment;

        return $enrollment ? 'Hạng '.$enrollment->license_class_code.($enrollment->course_code ? ' - Khóa '.$enrollment->course_code : '') : 'Chưa ghi danh khóa học';
    }
}
