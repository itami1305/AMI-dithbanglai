<?php

namespace App\Http\Controllers\Admin\App;

use App\Models\SessionReview;
use App\Models\Teacher;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Đánh giá giáo viên: xem tổng hợp theo giáo viên. */
class TeacherReviewAdminController extends AppAdminController
{
    public function index(Request $request): View
    {
        return $this->tryAction('tải đánh giá giáo viên', function () use ($request) {
            $term = trim((string) $request->query('q', ''));

            $teachers = Teacher::query()
                ->with(['school:id,name', 'account'])
                ->withCount(['reviews as review_count' => fn (Builder $q) => $q->where('is_excluded', false)])
                ->withAvg(['reviews as avg_stars' => fn (Builder $q) => $q->where('is_excluded', false)], 'stars')
                ->withCount(['reviews as reported_count' => fn (Builder $q) => $q->whereNotNull('reported_at')])
                ->when($term !== '', fn ($q) => $q->where(fn ($q) => $q->where('name', 'like', "%{$term}%")->orWhere('phone', 'like', "%{$term}%")))
                ->orderByDesc('review_count')
                ->paginate(25)
                ->withQueryString();

            return view('admin.app.teacher-reviews', compact('teachers', 'term'));
        });
    }

    public function show(Request $request, Teacher $teacher): View
    {
        return $this->tryAction('tải đánh giá của giáo viên', function () use ($request, $teacher) {
            $reviews = SessionReview::query()
                ->with(['booking.student:id,name', 'booking.session:id,starts_at'])
                ->where('teacher_id', $teacher->id)
                ->latest()
                ->paginate(20)
                ->withQueryString();

            return view('admin.app.teacher-review-detail', compact('teacher', 'reviews'));
        });
    }
}
