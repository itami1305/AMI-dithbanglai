<?php

namespace App\Http\Requests\Admin;

use App\Support\SafeHtml;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

class TipRequest extends FormRequest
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
            'title' => ['required', 'string', 'max:200'],
            'content' => ['required', 'string', 'max:20000', function (string $attribute, mixed $value, Closure $fail): void {
                if (SafeHtml::text(SafeHtml::clean($value)) === '') {
                    $fail('Nội dung mẹo không được để trống.');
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
        return ['title' => 'tiêu đề', 'content' => 'nội dung', 'sort_order' => 'thứ tự', 'is_active' => 'trạng thái'];
    }
}
