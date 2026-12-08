<?php

namespace App\Http\Resources;

use App\Models\LicenseClass;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin LicenseClass */
class LicenseClassResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'code' => $this->code,
            'name' => $this->name,
            'description' => $this->description,
            'question_set' => $this->question_set_code,
            'exam' => [
                'total' => $this->total,
                'minutes' => $this->minutes,
                'pass_score' => $this->pass_score,
                'critical_count' => $this->critical_count,
                'structure' => $this->structure,
            ],
        ];
    }
}
