<?php

namespace App\Http\Controllers\Api\App;

use App\Enums\BookingStatus;
use App\Http\Controllers\Api\ApiController;
use App\Http\Resources\App\SessionResource;
use App\Http\Resources\App\TeacherResource;
use App\Models\Student;
use App\Models\Teacher;
use App\Services\App\StudentProgress;
use App\Services\App\TeacherReviews;
use App\Services\App\TeacherTasks;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TeacherController extends ApiController
{
    public function __construct(private TeacherReviews $reviews, private StudentProgress $progress) {}

    public function dashboard(Request $request, TeacherTasks $tasks): JsonResponse
    {
        return $this->attempt('tải lịch dạy', function () use ($request, $tasks) {
            $teacher = $this->teacher($request);
            $today = $teacher->sessions()->notCancelled()->whereDate('starts_at', today())->orderBy('starts_at')
                ->with(TeacherSessionController::RELATIONS)->withCount('holdingBookings')->get();

            return $this->success([
                'teacher' => new TeacherResource($teacher),
                'stats' => $this->stats($teacher) + [
                    'today_done' => $today->filter(fn ($session): bool => $session->state() === 'finished')->count(),
                    'today_total' => $today->count(),
                ],
                'tasks' => $tasks->for($teacher),
                'sessions' => SessionResource::collection($today),
                'pending_bookings' => $teacher->sessions()->notCancelled()->where('starts_at', '>', now())->whereHas('bookings', fn ($query) => $query->where('status', BookingStatus::Pending))->count(),
                'unread' => $this->account($request)->notifications()->whereNull('read_at')->count(),
            ]);
        });
    }

    public function profile(Request $request): JsonResponse
    {
        return $this->attempt('tải hồ sơ giáo viên', function () use ($request) {
            $teacher = $this->teacher($request);

            return $this->success(['teacher' => new TeacherResource($teacher), 'stats' => $this->stats($teacher), 'rating' => $this->reviews->score($teacher)]);
        });
    }

    public function updateProfile(Request $request): JsonResponse
    {
        return $this->attempt('lưu hồ sơ giáo viên', function () use ($request) {
            $input = $this->input($request, [
                'email' => ['nullable', 'email', 'max:150'],
                'vehicle_plate' => ['nullable', 'string', 'max:20'],
                'vehicle_type' => ['nullable', 'string', 'max:50'],
                'training_ground' => ['nullable', 'string', 'max:150'],
            ], ['email' => 'email', 'vehicle_plate' => 'biển số', 'vehicle_type' => 'loại xe', 'training_ground' => 'bãi tập']);
            $teacher = $this->teacher($request);
            $teacher->update($input);

            return $this->success(['teacher' => new TeacherResource($teacher), 'stats' => $this->stats($teacher), 'rating' => $this->reviews->score($teacher)], 'Đã lưu thông tin.');
        });
    }

    /** Học viên đã từng đặt ca với giáo viên này. */
    public function students(Request $request): JsonResponse
    {
        return $this->attempt('tải danh sách học viên', function () use ($request) {
            $input = $this->input($request, ['q' => ['nullable', 'string', 'max:100']], ['q' => 'từ khóa']);
            $students = $this->myStudents($this->teacher($request))->with('enrollment')
                ->when($input['q'] ?? null, fn (Builder $query, string $term) => $query->where(fn (Builder $query) => $query
                    ->where('name', 'like', "%{$term}%")->orWhereHas('enrollment', fn (Builder $query) => $query->where('course_code', 'like', "%{$term}%"))))
                ->orderBy('name')->limit(200)->get();

            return $this->success($students->map(function (Student $student): array {
                $summary = $this->progress->summary($student);

                return [
                    'id' => $student->id,
                    'name' => $student->name,
                    'license_class' => $student->enrollment?->license_class_code,
                    'course_code' => $student->enrollment?->course_code,
                    ...$summary,
                ];
            }));
        });
    }

    public function reviews(Request $request): JsonResponse
    {
        return $this->attempt('tải đánh giá', fn () => $this->success($this->reviews->summary($this->teacher($request))));
    }

    public function reportReview(Request $request, int $review): JsonResponse
    {
        return $this->attempt('báo AMI về đánh giá', function () use ($request, $review) {
            $input = $this->input($request, ['reason' => ['required', 'string', 'max:500']], ['reason' => 'lý do']);
            $this->teacher($request)->reviews()->findOrFail($review)->update(['report_reason' => $input['reason'], 'reported_at' => now()]);

            return $this->success(message: 'Đã gửi AMI xem xét đánh giá này.');
        });
    }

    /** @return array{month_sessions: int, month_hours: float, active_students: int} */
    private function stats(Teacher $teacher): array
    {
        $month = $teacher->sessions()->notCancelled()->whereBetween('starts_at', [now()->startOfMonth(), now()])
            ->whereHas('bookings', fn ($query) => $query->where('status', BookingStatus::Completed))->get();

        return [
            'month_sessions' => $month->count(),
            'month_hours' => round($month->sum(fn ($session): float => $session->hours()), 1),
            'active_students' => $this->myStudents($teacher)->whereHas('enrollment', fn ($query) => $query->where('status', 'studying'))->count(),
        ];
    }

    /** @return Builder<Student> */
    private function myStudents(Teacher $teacher): Builder
    {
        return Student::query()->whereHas('bookings', fn ($query) => $query->whereIn('status', BookingStatus::HOLDING)
            ->whereHas('session', fn ($query) => $query->where('teacher_id', $teacher->id)));
    }
}
