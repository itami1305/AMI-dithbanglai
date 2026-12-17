<?php

namespace App\Http\Controllers\Admin\App;

use App\Models\SessionReview;
use App\Models\Teacher;
use App\Support\AppSettings;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Thưởng đánh giá giáo viên: tổng hợp số lượt đủ điều kiện nhận thưởng theo tháng. */
class TeacherRewardController extends AppAdminController
{
    public function index(Request $request): View
    {
        return $this->tryAction('tải thưởng giáo viên', function () use ($request) {
            $term = trim((string) $request->query('q', ''));
            $minStars = (int) AppSettings::get('app_reward_min_stars');
            $amount = (int) AppSettings::get('app_reward_amount');

            // 3 tháng gần nhất
            $months = collect([0, 1, 2])->map(fn (int $ago) => today()->startOfMonth()->subMonths($ago));

            $teachers = Teacher::query()
                ->with(['school:id,name'])
                ->when($term !== '', fn ($q) => $q->where(fn ($q) => $q->where('name', 'like', "%{$term}%")->orWhere('phone', 'like', "%{$term}%")))
                ->whereHas('reviews', fn (Builder $q) => $q->where('is_excluded', false)->where('stars', '>=', $minStars))
                ->withCount(['reviews as review_count' => fn (Builder $q) => $q->where('is_excluded', false)])
                ->orderByDesc('review_count')
                ->paginate(25)
                ->withQueryString();

            // Tính thưởng từng giáo viên theo tháng
            $teacherIds = $teachers->pluck('id');
            $rewardsByTeacher = SessionReview::query()
                ->whereIn('teacher_id', $teacherIds)
                ->where('is_excluded', false)
                ->where('stars', '>=', $minStars)
                ->whereBetween('created_at', [$months->last()->startOfDay(), $months->first()->endOfMonth()->endOfDay()])
                ->selectRaw('teacher_id, DATE_FORMAT(created_at, \'%Y-%m\') as month, COUNT(*) as good_count')
                ->groupBy('teacher_id', 'month')
                ->get()
                ->groupBy('teacher_id');

            return view('admin.app.teacher-rewards', compact('teachers', 'term', 'months', 'minStars', 'amount', 'rewardsByTeacher'));
        });
    }
}
