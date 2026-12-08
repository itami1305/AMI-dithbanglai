<?php

namespace App\Http\Resources;

use App\Models\Question;
use App\Models\QuestionSet;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Question */
class QuestionResource extends JsonResource
{
    private string $setCode = 'oto';

    /** Bộ đang ôn, quyết định giá trị is_critical. */
    public function inSet(string $code): static
    {
        $this->setCode = $code;

        return $this;
    }

    public function toArray(Request $request): array
    {
        $critical = $this->sets->filter(fn (QuestionSet $set) => (bool) $set->pivot->is_critical)->pluck('code');

        return [
            'number' => $this->number,
            'slug' => $this->slug,
            'text' => $this->text,
            'chapter' => ['number' => $this->chapter->number, 'name' => $this->chapter->name],
            'options' => $this->options,
            'correct_index' => $this->correct_index,
            'image_url' => $this->image ? route('api.questions.image', $this->number) : null,
            'tip' => $this->tip,
            'explanation' => $this->explanation === null
                ? null
                : ['text' => $this->explanation, 'status' => $this->explanation_status],
            'sets' => $this->sets->pluck('code')->all(),
            'critical_in' => $critical->values()->all(),
            'is_critical' => $critical->contains($this->setCode),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
