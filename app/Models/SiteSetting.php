<?php

namespace App\Models;

use App\Enums\SettingType;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class SiteSetting extends Model
{
    use Auditable;

    /**
     * Vietnamese display names for the known setting keys.
     *
     * @var array<string, string>
     */
    public const LABELS = [
        'name' => 'Tên website',
        'title' => 'Tiêu đề trang (SEO)',
        'description' => 'Mô tả website',
        'hotline' => 'Số hotline',
        'email' => 'Email liên hệ',
        'website' => 'Địa chỉ website',
        'address' => 'Địa chỉ văn phòng',
        'hours' => 'Giờ làm việc',
        'lead_interests' => 'Nhu cầu tư vấn (form đăng ký)',
        'stats' => 'Số liệu nổi bật trang chủ',
        'hero_image' => 'Ảnh hero trang chủ',
        'intro_image' => 'Ảnh phần giới thiệu (Khám phá thêm)',
        'intro_background' => 'Ảnh nền mờ phần giới thiệu',
        'header_logo' => 'Logo header',
        'footer_logo' => 'Logo footer',
        'zalo' => 'Liên kết Zalo',
        'videos' => 'Video giới thiệu trang chủ',
    ];

    public $incrementing = false;

    public $timestamps = false;

    protected $primaryKey = 'key';

    protected $keyType = 'string';

    /** Uploaded setting images live under public/uploads/settings, served directly by the web server. */
    public const UPLOAD_DISK = 'uploads';

    public const UPLOAD_DIR = 'settings';

    protected $fillable = ['key', 'type', 'value'];

    protected $attributes = ['type' => 'json'];

    protected function casts(): array
    {
        return ['value' => 'json', 'type' => SettingType::class];
    }

    /**
     * Public URL of an image setting. The value is a path relative to the public folder.
     */
    public function fileUrl(): ?string
    {
        return $this->type === SettingType::File && is_string($this->value) && $this->value !== '' ? asset($this->value) : null;
    }

    /**
     * Path of the uploaded file on the uploads disk, or null when the value points at a bundled default image.
     */
    public function uploadedPath(): ?string
    {
        $prefix = self::UPLOAD_DISK.'/';

        return $this->type === SettingType::File && is_string($this->value) && str_starts_with($this->value, $prefix.self::UPLOAD_DIR.'/')
            ? substr($this->value, strlen($prefix))
            : null;
    }

    public function label(): string
    {
        return self::LABELS[$this->key] ?? Str::headline($this->key);
    }

    /**
     * Short, human-readable summary of the stored value for list views.
     */
    public function preview(int $limit = 120): string
    {
        return Str::limit($this->flatten($this->value), $limit);
    }

    private function flatten(mixed $value): string
    {
        if (is_array($value)) {
            $separator = collect($value)->contains(fn (mixed $item): bool => is_array($item)) ? '; ' : ', ';

            return collect($value)->map(fn (mixed $item): string => is_array($item) ? implode(' ', array_map(fn (mixed $part): string => $this->flatten($part), $item)) : $this->flatten($item))->filter()->implode($separator);
        }

        if (is_bool($value)) {
            return $value ? 'Có' : 'Không';
        }

        return trim((string) $value);
    }
}
