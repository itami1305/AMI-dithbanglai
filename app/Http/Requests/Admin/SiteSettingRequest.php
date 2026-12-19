<?php

namespace App\Http\Requests\Admin;

use App\Enums\SettingType;
use App\Models\SiteSetting;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SiteSettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * The setting being edited, or null when creating one.
     */
    public function setting(): ?SiteSetting
    {
        $setting = $this->route('setting');

        return $setting instanceof SiteSetting ? $setting : null;
    }

    /**
     * Type of the value: fixed for an existing setting, chosen in the form for a new one.
     */
    public function settingType(): SettingType
    {
        return $this->setting()?->type ?? SettingType::tryFrom((string) $this->input('type')) ?? SettingType::Text;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $setting = $this->setting();
        $rules = ['value' => $this->settingType()->rules($setting?->value !== null && $setting->value !== '')];

        if ($setting === null) {
            $rules['key'] = ['required', 'string', 'max:50', 'regex:/^[a-z][a-z0-9_]*$/', 'not_in:create', Rule::unique('site_settings', 'key')];
            $rules['type'] = ['required', Rule::enum(SettingType::class)];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['key' => 'mã', 'type' => 'loại dữ liệu', 'value' => 'giá trị'];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'key.regex' => 'Mã chỉ gồm chữ thường không dấu, số và dấu gạch dưới, bắt đầu bằng chữ.',
            'value.regex' => 'Màu phải có dạng #RRGGBB, ví dụ #ad0909.',
            'value.image' => 'File tải lên phải là ảnh.',
            'value.mimes' => 'Ảnh phải là JPG, PNG, WEBP hoặc GIF.',
            'value.uploaded' => 'Không tải được ảnh lên máy chủ. Ảnh có thể vượt giới hạn dung lượng của máy chủ, vui lòng chọn ảnh nhỏ hơn rồi thử lại.',
        ] + ($this->settingType() === SettingType::File ? [
            'value.required' => 'Vui lòng chọn ảnh.',
            'value.max' => 'Ảnh không được vượt quá '.(SettingType::MAX_FILE_KB / 1024).' MB.',
        ] : []);
    }
}
