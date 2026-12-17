<?php

namespace App\Http\Resources\App;

use App\Models\BookingResult;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin BookingResult */
class ResultResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'version' => $this->version,
            'present' => $this->present,
            'hours' => $this->hours,
            'km' => $this->km,
            'comment' => $this->comment,
            'edit_reason' => $this->edit_reason,
            'recorded_at' => $this->created_at->toIso8601String(),
        ];
    }
}
