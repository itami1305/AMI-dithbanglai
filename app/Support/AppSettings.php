<?php

namespace App\Support;

use App\Enums\SettingType;
use App\Models\SiteSetting;

/**
 * Cấu hình của app di động, lưu chung bảng site_settings để sửa tại Admin → Website.
 */
class AppSettings
{
    /** @var array<string, array{0: SettingType, 1: mixed}> */
    public const DEFAULTS = [
        'app_maintenance' => [SettingType::Boolean, false],
        'app_min_version' => [SettingType::Text, '1.0.0'],
        'app_reward_min_stars' => [SettingType::Number, 4],
        'app_reward_amount' => [SettingType::Number, 20000],
        'app_exam_block_volume' => [SettingType::Boolean, true],
        'app_bank_name' => [SettingType::Text, ''],
        'app_bank_account' => [SettingType::Text, ''],
        'app_bank_owner' => [SettingType::Text, ''],
        'app_login_banner' => [SettingType::File, 'images/app-login-banner.webp'],
    ];

    public static function get(string $key): mixed
    {
        return SiteSetting::query()->find($key)?->value ?? self::DEFAULTS[$key][1] ?? null;
    }

    /**
     * Phần cấu hình app được đọc khi chưa đăng nhập.
     *
     * @return array{hotline: ?string, zalo: ?string, maintenance: bool, min_version: string, login_banner: string, site: array<string, mixed>}
     */
    public static function forApp(): array
    {
        return [
            'hotline' => self::get('hotline'),
            'zalo' => self::get('zalo'),
            'maintenance' => (bool) self::get('app_maintenance'),
            'min_version' => (string) self::get('app_min_version'),
            'login_banner' => self::image('app_login_banner'),
            'site' => collect(['email', 'website', 'address', 'hours', 'lead_interests'])
                ->mapWithKeys(fn (string $key): array => [$key => self::site($key)])->all(),
        ];
    }

    /** Thông tin chung của website; admin chưa sửa thì lấy giá trị mặc định trong config/site.php. */
    public static function site(string $key): mixed
    {
        return self::get($key) ?: config("site.{$key}");
    }

    /** Ảnh của website, trả đường dẫn tương đối vì máy ảo không hiểu localhost. */
    public static function image(string $key): string
    {
        return '/'.ltrim((string) self::site($key), '/');
    }
}
