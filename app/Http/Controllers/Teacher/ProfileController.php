<?php

namespace App\Http\Controllers\Teacher;

use App\Services\App\TeacherProfiles;
use App\Services\App\TeacherReviews;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Hồ sơ và đánh giá của chính giáo viên. Không bao giờ hiện tên học viên đánh giá. */
class ProfileController extends TeacherWebController
{
    public function __construct(private TeacherProfiles $profiles, private TeacherReviews $reviews) {}

    public function show(): View
    {
        return $this->tryAction('tải hồ sơ', fn () => view('teacher.profile', ['teacher' => $this->teacher(), 'stats' => $this->profiles->stats($this->teacher()), 'rating' => $this->reviews->score($this->teacher())]));
    }

    public function update(Request $request): RedirectResponse
    {
        return $this->tryApp('lưu hồ sơ', function () use ($request) {
            $this->profiles->update($this->teacher(), $request->all());

            return redirect()->route('teacher.profile')->with('status', 'Đã lưu hồ sơ.');
        });
    }

    public function reviews(): View
    {
        return $this->tryAction('tải đánh giá', fn () => view('teacher.reviews', ['reviews' => $this->reviews->summary($this->teacher())]));
    }

    public function reportForm(int $review): View
    {
        return $this->tryAction('mở đánh giá', fn () => view('teacher.review-report', ['review' => $this->teacher()->reviews()->with('booking.session')->findOrFail($review)]));
    }

    public function report(Request $request, int $review): RedirectResponse
    {
        return $this->tryApp('báo AMI về đánh giá', function () use ($request, $review) {
            $this->profiles->reportReview($this->teacher(), $review, $request->all());

            return $this->done($request, 'teacher.reviews.report', ['review' => $review], 'Đã gửi AMI xem xét đánh giá này.');
        });
    }
}
