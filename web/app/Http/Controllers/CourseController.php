<?php

namespace App\Http\Controllers;

class CourseController extends Controller
{
    public function index()
    {
        return view('pages.courses', ['courses' => config('courses.items')]);
    }

    public function show(string $slug)
    {
        $course = config('courses.items')[$slug] ?? abort(404);

        $packages = array_map(fn (array $package) => $package + [
            'price' => (int) (round($course['price'] * $package['multiplier'] / 10000) * 10000),
        ], config('courses.packages'));

        return view('pages.course', compact('slug', 'course', 'packages'));
    }
}
