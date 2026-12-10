<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class SiteSetting extends Model
{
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
    ];

    public $incrementing = false;

    public $timestamps = false;

    protected $primaryKey = 'key';

    protected $keyType = 'string';

    protected $fillable = ['key', 'value'];

    protected function casts(): array
    {
        return ['value' => 'json'];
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
