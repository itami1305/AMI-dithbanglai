<?php

namespace App\Http\Resources\App;

use App\Models\TrainingCourse;
use App\Services\App\TrainingRules;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin TrainingCourse */
class TrainingCourseResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'name' => $this->name,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'license_class' => $this->license_class_code,
            'program' => $this->program?->value,
            'program_label' => $this->program?->label() ?? $this->license_class_code,
            'is_upgrade' => $this->program?->isUpgrade() ?? false,
            'starts_on' => $this->starts_on->toDateString(),
            'ends_on' => $this->ends_on?->toDateString(),
            'class_theory_students' => $this->class_theory_students,
            'remote_theory_students' => $this->remote_theory_students,
            'report_no' => $this->report_no,
            'reported_on' => $this->reported_on?->toDateString(),
            'report_due_on' => $this->program ? app(TrainingRules::class)->on($this->starts_on)->reportDueOn($this->program, $this->starts_on)->toDateString() : null,
            'decision_no' => $this->decision_no,
            ...array_map(fn (string $column): ?string => $this->{$column}?->toDateString(), array_combine($dates = array_keys(TrainingCourse::OPTIONAL_DATES), $dates)),
            ...$this->resource->only(array_keys(TrainingCourse::PLAN_COUNTS)),
            'note' => $this->note,
            'is_open' => $this->is_open,
            'students' => $this->enrollments_count ?? 0,
        ];
    }
}
