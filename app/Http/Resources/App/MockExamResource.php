<?php

namespace App\Http\Resources\App;

use App\Models\MockExam;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin MockExam */
class MockExamResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'license_class' => $this->license_class_code,
            'total' => $this->total,
            'pass_score' => $this->pass_score,
            'score' => $this->score,
            'passed' => $this->passed,
            'critical_failed' => $this->critical_failed,
            'started_at' => $this->created_at->toIso8601String(),
            'expires_at' => $this->expires_at->toIso8601String(),
            'seconds_left' => max(0, (int) now()->diffInSeconds($this->expires_at, false)),
            'submitted_at' => $this->submitted_at?->toIso8601String(),
        ];
    }
}
