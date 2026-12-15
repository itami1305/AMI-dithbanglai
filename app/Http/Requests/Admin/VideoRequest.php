<?php

namespace App\Http\Requests\Admin;

use App\Models\Video;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

class VideoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:150'],
            'youtube_url' => ['nullable', 'string', 'max:255', function (string $attribute, mixed $value, Closure $fail): void {
                if (Video::parseYoutubeId($value) === null) {
                    $fail('Link YouTube không hợp lệ. Dán link dạng https://www.youtube.com/watch?v=... hoặc https://youtu.be/...');
                }
            }],
            'sort_order' => ['required', 'integer', 'min:0', 'max:65535'],
            'is_active' => ['required', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['title' => 'tiêu đề', 'youtube_url' => 'link YouTube', 'sort_order' => 'thứ tự', 'is_active' => 'trạng thái'];
    }
}
