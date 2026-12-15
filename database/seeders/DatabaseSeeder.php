<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Nạp giá trị mặc định. Chạy lại nhiều lần được: nhóm dữ liệu nào đã có thì giữ nguyên,
 * nên không ghi đè giá hay nội dung đã sửa trực tiếp trong database.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            AdminUserSeeder::class,
            SiteSettingSeeder::class,
            VideoSeeder::class,
            TipSeeder::class,
            LicenseClassSeeder::class,
            CourseSeeder::class,
            QuestionSeeder::class,
        ]);
    }
}
