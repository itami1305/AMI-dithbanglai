<?php

namespace App\Http\Resources\App;

use App\Models\Question;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\URL;

/**
 * Câu hỏi gửi cho app. Cố ý KHÔNG có đáp án: đáp án chỉ trả sau khi chọn hoặc nộp bài.
 *
 * @mixin Question
 */
class QuestionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'number' => $this->number,
            'chapter' => $this->chapter_number,
            'text' => $this->text,
            'options' => $this->options,
            'is_critical' => (bool) $this->pivot?->is_critical,
            'image' => $this->image ? URL::temporarySignedRoute('api.app.files.question', now()->addHours(6), ['number' => $this->number], false) : null,
        ];
    }
}
