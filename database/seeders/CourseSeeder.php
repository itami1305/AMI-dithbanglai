<?php

namespace Database\Seeders;

use App\Models\Course;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CourseSeeder extends Seeder
{
    private const ICONS = ['hang-a1' => 'motorcycle', 'hang-b' => 'car', 'hang-c1-c' => 'truck'];

    public function run(): void
    {
        if (Course::exists()) {
            return;
        }

        DB::transaction(function () {
            $order = 0;

            foreach (config('courses.items') as $slug => $item) {
                $course = Course::create([
                    'slug' => $slug,
                    'code' => $item['code'],
                    'name' => $item['name'],
                    'title' => $item['title'],
                    'kicker' => $item['kicker'],
                    'icon' => self::ICONS[$slug] ?? 'car',
                    'featured' => $item['featured'],
                    'button_label' => $item['button'],
                    'description' => $item['description'],
                    'seo_description' => $item['seo'],
                    'price_note' => 'Giá và quyền lợi minh họa; vui lòng xác nhận với tư vấn viên trước khi đăng ký.',
                    'features' => array_map('strip_tags', $item['features']),
                    'sort_order' => ++$order,
                ]);

                foreach (config('courses.packages') as $index => $package) {
                    $groups = [['label' => $package['label'], 'items' => $package['benefits']]];

                    if (isset($package['extra_benefits'])) {
                        $groups[] = ['label' => $package['extra_label'], 'items' => $package['extra_benefits']];
                    }

                    $course->packages()->create([
                        'code' => Str::slug($package['name']),
                        'name' => $package['name'],
                        'description' => $package['description'],
                        'featured' => $index === 1,
                        'theme' => $index === 2 ? 'dark' : 'light',
                        'amount' => (int) (round($item['price'] * $package['multiplier'] / 10000) * 10000),
                        'unit' => 'khóa',
                        'benefit_groups' => $groups,
                        'sort_order' => $index + 1,
                    ]);
                }
            }
        });
    }
}
