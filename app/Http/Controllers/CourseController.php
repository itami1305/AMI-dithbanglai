<?php

namespace App\Http\Controllers;

use App\Models\Course;

class CourseController extends Controller
{
    public function index()
    {
        $courses = Course::query()->where('is_active', true)->with('packages')->orderBy('sort_order')->get()
            ->mapWithKeys(fn (Course $course) => [$course->slug => $this->card($course)])->all();

        return view('pages.courses', compact('courses'));
    }

    public function show(string $slug)
    {
        $item = Course::query()->where('slug', $slug)->where('is_active', true)->with('packages')->firstOrFail();
        $course = $this->card($item);
        $packages = $item->packages->map(function ($package) {
            $groups = $package->benefit_groups ?? [];

            return [
                'name' => $package->name, 'description' => $package->description,
                'price' => $package->amount, 'label' => $groups[0]['label'] ?? '',
                'benefits' => $groups[0]['items'] ?? [],
                'extra_label' => $groups[1]['label'] ?? '', 'extra_benefits' => $groups[1]['items'] ?? [],
                'featured' => $package->featured, 'dark' => $package->theme === 'dark',
            ];
        });

        return view('pages.course', compact('slug', 'course', 'packages'));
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
