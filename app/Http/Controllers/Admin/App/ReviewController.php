<?php

namespace App\Http\Controllers\Admin\App;

use App\Models\SessionReview;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Xem và xử lý đánh giá buổi học. */
class ReviewController extends AppAdminController
{
    public function index(Request $request): View
    {
        return $this->tryAction('tải đánh giá', function () use ($request) {
            $reported = $request->boolean('reported');

            return view('admin.app.reviews', [
                'reported' => $reported,
                'reportedCount' => SessionReview::query()->whereNotNull('reported_at')->count(),
                'reviews' => SessionReview::query()->with(['teacher:id,name', 'booking.student:id,name', 'booking.session:id,starts_at'])
                    ->when($reported, fn (Builder $query) => $query->whereNotNull('reported_at'))
                    ->latest()->paginate(20)->withQueryString(),
            ]);
        });
    }

    public function edit(SessionReview $review): View
    {
        return $this->tryAction('mở đánh giá', fn () => view('admin.app.review-form', ['review' => $review->load(['teacher', 'booking.student', 'booking.session'])]));
    }

    public function update(Request $request, SessionReview $review): RedirectResponse
    {
        return $this->tryAction('xử lý đánh giá', function () use ($request, $review) {
            $input = $request->validate(['is_hidden' => ['required', 'boolean'], 'is_excluded' => ['required', 'boolean'], 'moderation_note' => ['nullable', 'string', 'max:255']]);
            if (($input['is_hidden'] || $input['is_excluded']) && blank($input['moderation_note'] ?? null)) {
                return back()->withInput()->withErrors(['moderation_note' => 'Cần ghi lý do khi ẩn nhận xét hoặc loại điểm.']);
            }
            $review->update($input);

            return $this->done($request, 'admin.app-reviews.edit', ['review' => $review], 'Đã lưu xử lý đánh giá.');
        });
    }
}
