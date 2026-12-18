<?php

namespace App\Services\App;

use App\Enums\BookingStatus;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\TrainingSession;
use App\Support\ValidationMessages;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Validator;

/** Hồ sơ, số liệu và đánh giá của chính giáo viên, dùng chung cho app và trang web. */
class TeacherProfiles
{
    /** @param  array<string, mixed>  $input */
    public function update(Teacher $teacher, array $input): void
    {
        $teacher->update(Validator::make($input, [
            'email' => ['nullable', 'email', 'max:150'],
            'vehicle_plate' => ['nullable', 'string', 'max:20'],
            'vehicle_type' => ['nullable', 'string', 'max:50'],
            'training_ground' => ['nullable', 'string', 'max:150'],
        ], ValidationMessages::ALL, ['email' => 'email', 'vehicle_plate' => 'biển số', 'vehicle_type' => 'loại xe', 'training_ground' => 'bãi tập'])->validate());
    }

    /** @param  array<string, mixed>  $input */
    public function reportReview(Teacher $teacher, int $reviewId, array $input): void
    {
        $data = Validator::make($input, ['reason' => ['required', 'string', 'max:500']], ValidationMessages::ALL, ['reason' => 'lý do'])->validate();
        $teacher->reviews()->findOrFail($reviewId)->update(['report_reason' => $data['reason'], 'reported_at' => now()]);
    }

    /** @return array{month_sessions: int, month_hours: float, active_students: int} */
    public function stats(Teacher $teacher): array
    {
        $month = $teacher->sessions()->notCancelled()->whereBetween('starts_at', [now()->startOfMonth(), now()])
            ->whereHas('bookings', fn ($query) => $query->where('status', BookingStatus::Completed))->get();

        return [
            'month_sessions' => $month->count(),
            'month_hours' => round($month->sum(fn (TrainingSession $session): float => $session->hours()), 1),
            'active_students' => $this->students($teacher)->whereHas('enrollment', fn ($query) => $query->where('status', 'studying'))->count(),
        ];
    }

    /**
     * Học viên đã từng có chỗ trong ca của giáo viên này.
     *
     * @return Builder<Student>
     */
    public function students(Teacher $teacher): Builder
    {
        return Student::query()->whereHas('bookings', fn ($query) => $query->whereIn('status', BookingStatus::HOLDING)
            ->whereHas('session', fn ($query) => $query->where('teacher_id', $teacher->id)));
    }
}
