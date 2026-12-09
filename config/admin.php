<?php

use App\Models\Chapter;
use App\Models\Course;
use App\Models\CoursePackage;
use App\Models\ExamSchedule;
use App\Models\ExamSchool;
use App\Models\LicenseClass;
use App\Models\QuestionSet;
use App\Models\SiteSetting;

return [
    'seed' => [
        'email' => env('ADMIN_SEED_EMAIL'),
        'password' => env('ADMIN_SEED_PASSWORD'),
    ],
    'site' => [
        'label' => 'Thông tin website', 'model' => SiteSetting::class, 'key' => 'key',
        'fields' => ['key' => 'required|string|max:50', 'value' => 'required|json'], 'json' => ['value'],
    ],
    'classes' => [
        'label' => 'Hạng bằng', 'model' => LicenseClass::class,
        'fields' => ['code' => 'required|string|max:10', 'name' => 'required|string|max:100', 'description' => 'required|string|max:255', 'question_set_code' => 'required|exists:question_sets,code', 'total' => 'required|integer|min:1|max:65535', 'minutes' => 'required|integer|min:1|max:65535', 'pass_score' => 'required|integer|min:1|max:65535', 'critical_count' => 'required|integer|min:0|max:65535', 'structure' => 'required|json', 'sort_order' => 'required|integer|min:0|max:65535', 'is_active' => 'required|boolean'],
        'json' => ['structure'], 'boolean' => ['is_active'],
    ],
    'courses' => [
        'label' => 'Khóa học', 'model' => Course::class,
        'fields' => ['slug' => 'required|string|max:100', 'code' => 'required|string|max:20', 'name' => 'required|string|max:150', 'title' => 'required|string|max:150', 'kicker' => 'required|string|max:150', 'icon' => 'required|string|max:50', 'featured' => 'required|boolean', 'button_label' => 'required|string|max:100', 'description' => 'required|string|max:500', 'seo_description' => 'required|string|max:300', 'price_note' => 'nullable|string|max:300', 'features' => 'required|json', 'sort_order' => 'required|integer|min:0|max:65535', 'is_active' => 'required|boolean'],
        'json' => ['features'], 'boolean' => ['featured', 'is_active'],
    ],
    'packages' => [
        'label' => 'Gói học', 'model' => CoursePackage::class,
        'fields' => ['course_id' => 'required|exists:courses,id', 'code' => 'required|string|max:50', 'name' => 'required|string|max:100', 'description' => 'required|string|max:500', 'featured' => 'required|boolean', 'theme' => 'required|in:light,dark', 'amount' => 'required|integer|min:0|max:4294967295', 'original_amount' => 'nullable|integer|min:0|max:4294967295', 'unit' => 'required|string|max:20', 'benefit_groups' => 'required|json', 'sort_order' => 'required|integer|min:0|max:65535', 'is_active' => 'required|boolean'],
        'json' => ['benefit_groups'], 'boolean' => ['featured', 'is_active'],
    ],
    'sets' => [
        'label' => 'Bộ đề', 'model' => QuestionSet::class,
        'fields' => ['code' => 'required|string|max:10', 'name' => 'required|string|max:100', 'short_label' => 'required|string|max:30', 'sort_order' => 'required|integer|min:0|max:65535'],
    ],
    'chapters' => [
        'label' => 'Chương', 'model' => Chapter::class, 'key' => 'number',
        'fields' => ['number' => 'required|integer|min:1|max:255', 'name' => 'required|string|max:200'],
    ],
    'schools' => [
        'label' => 'Trường thi', 'model' => ExamSchool::class,
        'fields' => ['code' => 'required|string|max:50', 'name' => 'required|string|max:200', 'province' => 'required|string|max:100', 'address' => 'required|string|max:300', 'phone' => 'nullable|string|max:30'],
    ],
    'schedules' => [
        'label' => 'Lịch thi', 'model' => ExamSchedule::class,
        'fields' => ['exam_school_id' => 'required|integer|exists:exam_schools,id', 'date' => 'required|date_format:Y-m-d', 'license_classes' => 'required|json'],
        'json' => ['license_classes'],
    ],
];
