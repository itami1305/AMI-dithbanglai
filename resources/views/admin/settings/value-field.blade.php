{{-- Value control for one setting type. Requires $type (SettingType), $setting; optional $disabled (hidden alternative on the create form). --}}
@use(App\Enums\SettingType)
@php
    $disabled = $disabled ?? false;
    $current = $setting->exists && $setting->type === $type ? $setting->value : null;
    $value = old('value', $type === SettingType::Json && $current !== null ? json_encode($current, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) : (is_bool($current) ? (int) $current : $current));
@endphp
<div class="full" data-setting-value="{{ $type->value }}" @if($disabled) hidden @endif>
@switch($type)
    @case(SettingType::File)
        @if($setting->exists && $url = $setting->fileUrl())
            <div class="setting-current"><img src="{{ $url }}" alt="Ảnh hiện tại" data-uploadfile-preview-for="value"><small class="muted">Ảnh hiện tại: {{ $setting->value }}</small></div>
        @endif
        @include('admin.partials.upload-file', ['name' => 'value', 'label' => $setting->exists ? 'Tải ảnh mới để thay thế' : 'Ảnh', 'accept' => '.jpg,.jpeg,.png,.webp,.gif', 'maxKb' => SettingType::MAX_FILE_KB, 'hint' => 'JPG, PNG, WEBP hoặc GIF, tối đa '.(SettingType::MAX_FILE_KB / 1024).' MB. Để trống nếu giữ ảnh hiện tại. '.(\App\Models\SiteSetting::IMAGE_HINTS[$setting->key] ?? ''), 'disabled' => $disabled])
        @break
    @case(SettingType::Color)
        <label>Giá trị
            <span class="color-field"><input type="color" value="{{ preg_match('/^#[0-9A-Fa-f]{6}$/', (string) $value) ? $value : '#ad0909' }}" data-color-picker aria-label="Chọn màu" @disabled($disabled)><input name="value" value="{{ $value }}" placeholder="#ad0909" pattern="#[0-9A-Fa-f]{6}" maxlength="7" required data-color-text @disabled($disabled)></span>
        </label>
        @break
    @case(SettingType::Boolean)
        <label>Giá trị <select name="value" @disabled($disabled)><option value="1" @selected((string) $value === '1')>Bật</option><option value="0" @selected((string) $value === '0')>Tắt</option></select></label>
        @break
    @case(SettingType::Textarea)
    @case(SettingType::Json)
        <label>Giá trị @if($type === SettingType::Json)<small class="muted">(JSON)</small>@endif<textarea name="value" rows="{{ $type === SettingType::Json ? 10 : 4 }}" required @disabled($disabled)>{{ $value }}</textarea></label>
        @break
    @default
        <label>Giá trị <input name="value" value="{{ $value }}" required @disabled($disabled)
            type="{{ match ($type) { SettingType::Number => 'number', SettingType::Email => 'email', SettingType::Url => 'url', default => 'text' } }}"
            @if($type === SettingType::Number) step="any" @endif @if($type === SettingType::Url) placeholder="https://" @endif></label>
@endswitch
</div>
