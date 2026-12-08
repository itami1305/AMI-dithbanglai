<?php

namespace Database\Seeders;

use App\Models\SiteSetting;
use Illuminate\Database\Seeder;
use Illuminate\Support\Arr;

class SiteSettingSeeder extends Seeder
{
    public function run(): void
    {
        $values = Arr::only(config('site'), [
            'name', 'title', 'description', 'hotline', 'email', 'website', 'address', 'hours', 'lead_interests',
        ]);

        $values['stats'] = [
            ['value' => '180.000+', 'label' => 'Học viên đã tốt nghiệp'],
            ['value' => '98%', 'label' => 'Tỉ lệ thi đậu ngay lần đầu'],
            ['value' => '63', 'label' => 'Sân tập liên kết toàn quốc'],
        ];

        foreach ($values as $key => $value) {
            SiteSetting::firstOrCreate(['key' => $key], ['value' => $value]);
        }
    }
}
