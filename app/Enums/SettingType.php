<?php

namespace App\Enums;

/**
 * Kind of value a site setting holds; decides the admin form control and the validation rules.
 */
enum SettingType: string
{
    case Text = 'text';
    case Textarea = 'textarea';
    case Number = 'number';
    case Email = 'email';
    case Url = 'url';
    case Color = 'color';
    case Boolean = 'boolean';
    case File = 'file';
    case Json = 'json';

    /** Max upload size for image settings, in kilobytes. */
    public const MAX_FILE_KB = 5120;

    /** Image extensions accepted for file settings (no SVG: it can carry scripts when served from the site). */
    public const FILE_MIMES = 'jpg,jpeg,png,webp,gif';

    public function label(): string
    {
        return match ($this) {
            self::Text => 'Văn bản',
            self::Textarea => 'Đoạn văn',
            self::Number => 'Số',
            self::Email => 'Email',
            self::Url => 'Liên kết (URL)',
            self::Color => 'Màu sắc',
            self::Boolean => 'Bật / tắt',
            self::File => 'File ảnh',
            self::Json => 'Dữ liệu JSON',
        };
    }

    /**
     * Validation rules for the submitted "value" field.
     *
     * @return array<int, string>
     */
    public function rules(bool $hasFile = false): array
    {
        return match ($this) {
            self::Text => ['required', 'string', 'max:500'],
            self::Textarea => ['required', 'string', 'max:5000'],
            self::Number => ['required', 'numeric'],
            self::Email => ['required', 'email', 'max:150'],
            self::Url => ['required', 'url', 'max:500'],
            self::Color => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            self::Boolean => ['required', 'boolean'],
            self::File => [$hasFile ? 'nullable' : 'required', 'file', 'image', 'mimes:'.self::FILE_MIMES, 'max:'.self::MAX_FILE_KB],
            self::Json => ['required', 'json'],
        };
    }

    /**
     * Turn a validated form value into what is stored in the JSON column.
     */
    public function cast(mixed $value): mixed
    {
        return match ($this) {
            self::Number => $value + 0,
            self::Boolean => filter_var($value, FILTER_VALIDATE_BOOLEAN),
            self::Json => json_decode($value, true, 512, JSON_THROW_ON_ERROR),
            default => is_string($value) ? trim($value) : $value,
        };
    }
}
