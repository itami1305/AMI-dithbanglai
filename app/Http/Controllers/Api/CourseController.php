<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\ApiException;
use App\Http\Resources\CourseResource;
use App\Models\Course;
use Illuminate\Http\JsonResponse;

class CourseController extends ApiController
{
    public function index(): JsonResponse
    {
        return $this->attempt('tải danh sách khóa học và giá', fn () => CourseResource::collection(
            Course::where('is_active', true)->with('packages')->orderBy('sort_order')->get(),
        )->response());
    }

    public function show(string $slug): JsonResponse
    {
        return $this->attempt('tải khóa học và giá các gói', function () use ($slug) {
            $course = Course::where('is_active', true)->where('slug', $slug)->with('packages')->first()
                ?? throw new ApiException(404, 'course_not_found', "Không tìm thấy khóa học \"{$slug}\".", ['slug' => $slug]);

            return (new CourseResource($course))->withDetail()->response();
        });
    }
}
