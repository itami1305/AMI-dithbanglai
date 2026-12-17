<?php

namespace App\Services\App;

use App\Models\SessionReview;
use App\Models\Teacher;
use App\Support\AppSettings;
use Illuminate\Support\Collection;

/** Tổng hợp đánh giá của một giáo viên. Không bao giờ trả tên học viên. */
class TeacherReviews
{
    /** @return array{average: float|null, count: int} */
    public function score(Teacher $teacher): array
    {
        $query = $teacher->reviews()->where('is_excluded', false);
        $count = $query->count();

        return ['average' => $count ? round((float) $query->avg('stars'), 1) : null, 'count' => $count];
    }

    /** @return array<string, mixed> */
    public function summary(Teacher $teacher): array
    {
        $minStars = (int) AppSettings::get('app_reward_min_stars');
        $amount = (int) AppSettings::get('app_reward_amount');
        $reviews = $teacher->reviews()->with('booking.session:id,starts_at')->latest()->get();
        /** @var Collection<int, SessionReview> $counted */
        $counted = $reviews->where('is_excluded', false);

        return $this->score($teacher) + [
            'distribution' => collect([5, 4, 3, 2, 1])->map(fn (int $stars): array => ['stars' => $stars, 'count' => $counted->where('stars', $stars)->count()])->all(),
            'criteria' => collect(SessionReview::CRITERIA)->map(function (string $label, string $key) use ($counted): array {
                $values = $counted->pluck('criteria')->map(fn (?array $criteria) => $criteria[$key] ?? null)->filter();

                return ['key' => $key, 'label' => $label, 'average' => $values->isEmpty() ? null : round($values->avg(), 1)];
            })->values()->all(),
            'reward' => [
                'min_stars' => $minStars,
                'amount' => $amount,
                'months' => collect([0, 1, 2])->map(function (int $ago) use ($counted, $minStars, $amount): array {
                    $month = today()->startOfMonth()->subMonths($ago);
                    $good = $counted->filter(fn (SessionReview $review): bool => $review->stars >= $minStars && $review->created_at->isSameMonth($month))->count();

                    return ['label' => 'Tháng '.$month->month, 'current' => $ago === 0, 'good' => $good, 'total' => $good * $amount];
                })->all(),
            ],
            'recent' => $reviews->take(20)->map(fn (SessionReview $review): array => [
                'id' => $review->id,
                'stars' => $review->stars,
                'session_date' => $review->booking->session->starts_at->toIso8601String(),
                'comment' => $review->is_hidden ? null : $review->comment,
                'rewarded' => ! $review->is_excluded && $review->stars >= $minStars,
                'reported' => $review->reported_at !== null,
            ])->values()->all(),
        ];
    }
}
