<?php

namespace App\Http\Controllers;

use App\Models\Course;

class CourseController extends Controller
{
    public function index()
    {
        return $this->tryAction('tải danh sách khóa học', function () {
            $courses = Course::query()->where('is_active', true)->with('packages')->orderBy('sort_order')->get()
                ->mapWithKeys(fn (Course $course) => [$course->slug => $this->card($course)])->all();

            return view('pages.courses', compact('courses'));
        });
    }

    public function show(string $slug)
    {
        return $this->tryAction('tải thông tin khóa học', function () use ($slug) {
            $item = Course::query()->where('slug', $slug)->where('is_active', true)->with('packages')->firstOrFail();
            $course = $this->card($item);
            $packages = $item->packages->map(fn ($package) => [
                'name' => $package->name, 'description' => $package->description, 'price' => $package->amount,
                'benefit_groups' => collect($package->benefit_groups ?? [])
                    ->map(fn (array $group) => ['label' => $group['label'] ?? '', 'items' => $group['items'] ?? []])
                    ->filter(fn (array $group) => $group['items'] !== [])->values()->all(),
                'featured' => $package->featured, 'dark' => $package->theme === 'dark',
            ]);

            return view('pages.course', compact('slug', 'course', 'packages'));
        });
    }

    private function card(Course $course): array
    {
        return [
            'code' => $course->code, 'name' => $course->name, 'title' => $course->title,
            'kicker' => $course->kicker, 'featured' => $course->featured,
            'button' => $course->button_label, 'description' => $course->description,
            'seo' => $course->seo_description, 'features' => $course->features ?? [],
            'price' => $course->packages->min('amount') ?? 0,
        ];
    }
}
