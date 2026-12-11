<?php

namespace Database\Seeders;

use App\Enums\SettingType;
use App\Models\SiteSetting;
use Illuminate\Database\Seeder;

class SiteSettingSeeder extends Seeder
{
    /**
     * Settings seeded from config/site.php, with the type that picks their admin form control.
     *
     * @var array<string, SettingType>
     */
    private const TYPES = [
        'name' => SettingType::Text,
        'title' => SettingType::Text,
        'description' => SettingType::Textarea,
        'hotline' => SettingType::Text,
        'email' => SettingType::Email,
        'website' => SettingType::Text,
        'address' => SettingType::Textarea,
        'hours' => SettingType::Textarea,
        'zalo' => SettingType::Url,
        'lead_interests' => SettingType::Json,
        'hero_image' => SettingType::File,
        'intro_image' => SettingType::File,
        'intro_background' => SettingType::File,
        'header_logo' => SettingType::File,
        'footer_logo' => SettingType::File,
    ];

    public function run(): void
    {
        foreach (self::TYPES as $key => $type) {
            SiteSetting::firstOrCreate(['key' => $key], ['type' => $type, 'value' => config("site.{$key}")]);
        }

        SiteSetting::firstOrCreate(['key' => 'stats'], ['type' => SettingType::Json, 'value' => [
            ['value' => '180.000+', 'label' => 'Học viên đã tốt nghiệp'],
            ['value' => '98%', 'label' => 'Tỉ lệ thi đậu ngay lần đầu'],
            ['value' => '63', 'label' => 'Sân tập liên kết toàn quốc'],
        ]]);
    }
}
