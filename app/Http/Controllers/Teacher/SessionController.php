<?php

namespace App\Http\Controllers\Teacher;

use App\Enums\BookingStatus;
use App\Enums\TrainingType;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\TrainingSession;
use App\Services\App\BookingService;
use App\Services\App\SchoolResources;
use App\Services\App\SchoolStudents;
use App\Services\App\TeacherSchedule;
use App\Support\ValidationMessages;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/** Lịch dạy theo tuần. Ai cũng chỉ thao tác trên ca của mình; điều hành xem thêm ca của giáo viên khác trong trường. */
class SessionController extends TeacherWebController
{
    public const STATES = ['upcoming' => ['t-n', 'Sắp tới'], 'in_progress' => ['t-w', 'Đang diễn ra'], 'finished' => ['t-ok', 'Đã kết thúc'], 'cancelled' => ['t-r', 'Đã hủy']];

    public function __construct(private TeacherSchedule $schedule, private BookingService $bookings, private SchoolStudents $students) {}

    public function index(Request $request, SchoolResources $resources): View
    {
        return $this->tryAction('tải lịch dạy', function () use ($request, $resources) {
            $teacher = $this->teacher();
            $filters = $request->validate(['tuan' => ['nullable', 'date_format:Y-m-d'], 'type' => ['nullable', 'string'], 'teacher' => ['nullable', 'integer']], ValidationMessages::ALL, ['tuan' => 'tuần', 'teacher' => 'giáo viên']);
            $type = TrainingType::tryFrom($filters['type'] ?? '');
            $from = Carbon::parse($filters['tuan'] ?? 'today')->startOfWeek(Carbon::MONDAY);
            $teacherId = $teacher->isManager() ? (int) ($filters['teacher'] ?? 0) : $teacher->id;
            $week = $this->visible($teacher)->notCancelled()->where('starts_at', '>=', $from)->where('starts_at', '<', $from->copy()->addWeek())
                ->when($teacherId > 0, fn (Builder $query) => $query->where('teacher_id', $teacherId));

            return view('teacher.sessions', [
                'teacher' => $teacher,
                'teacherId' => $teacherId,
                'teachers' => $teacher->isManager() ? $resources->teachers($teacher) : collect(),
                'type' => $type,
                'from' => $from,
                'counts' => (clone $week)->toBase()->selectRaw('type, count(*) as total')->groupBy('type')->pluck('total', 'type'),
                'days' => $week->when($type, fn (Builder $query) => $query->where('type', $type))
                    ->with(['teacher:id,name', 'vehicle', 'bookings.student:id,name'])->orderBy('starts_at')->get()
                    ->groupBy(fn (TrainingSession $session): string => $session->starts_at->toDateString()),
            ]);
        });
    }

    public function create(Request $request): View
    {
        return $this->tryAction('mở form khai ca', function () use ($request) {
            $teacher = $this->teacher();
            $candidates = $this->students->all($teacher)->map($this->students->candidate(...));

            return view('teacher.session-form', [
                'type' => TrainingType::tryFrom((string) $request->query('type', '')) ?? TrainingType::Yard,
                'ground' => $teacher->training_ground,
                'vehicles' => $this->schedule->vehicles($teacher),
                'teacher' => $teacher,
                'students' => $candidates->sortByDesc('needs_theory'),
            ]);
        });
    }

    public function store(Request $request): RedirectResponse
    {
        return $this->tryApp('khai ca', function () use ($request) {
            [$session, $assigned] = $this->schedule->open($this->teacher(), $request->all());

            return $this->back($request, $session->id, $assigned === 0 ? 'Đã khai ca. Học viên đặt được ngay.' : "Đã khai ca và xếp {$assigned} học viên.");
        });
    }

    public function show(int $session): View
    {
        return $this->tryAction('mở ca dạy', function () use ($session) {
            $teacher = $this->teacher();
            $model = $this->visible($teacher)->with(['teacher', 'vehicle', 'bookings.student.enrollment', 'bookings.latestResult'])->withCount('holdingBookings')->findOrFail($session);
            $mine = $model->teacher_id === $teacher->id;
            $taken = $model->bookings->filter(fn ($booking): bool => in_array($booking->status, BookingStatus::HOLDING, true))->pluck('student_id');

            return view('teacher.session', [
                'session' => $model,
                'mine' => $mine,
                'students' => $mine && $model->state() === 'upcoming'
                    ? $this->students->all($teacher)->whereNotIn('id', $taken)->map(fn (Student $student): array => $this->students->candidate($student)) : collect(),
            ]);
        });
    }

    public function assign(Request $request, int $session): RedirectResponse
    {
        return $this->tryApp('xếp học viên vào ca', function () use ($request, $session) {
            $input = $request->validate(['student_ids' => ['required', 'array', 'min:1', 'max:100']] + TeacherSchedule::STUDENTS, ValidationMessages::ALL, ['student_ids' => 'học viên', 'student_ids.*' => 'học viên']);
            $count = $this->bookings->assign($this->teacher(), $this->mine($session), array_map(intval(...), $input['student_ids']));

            return $this->back($request, $session, "Đã xếp {$count} học viên và báo lịch học.");
        });
    }

    public function attendance(Request $request, int $session): RedirectResponse
    {
        return $this->tryApp('điểm danh cả lớp', function () use ($request, $session) {
            $count = $this->bookings->attendFrom($this->mine($session), $request->all() + ['absent' => []]);

            return $this->back($request, $session, "Đã điểm danh {$count} học viên.");
        });
    }

    public function finish(Request $request, int $session): RedirectResponse
    {
        return $this->tryApp('kết thúc ca', function () use ($request, $session) {
            $this->schedule->finish($this->mine($session));

            return $this->back($request, $session, 'Đã kết thúc ca, hãy ghi kết quả buổi dạy.');
        });
    }

    public function cancel(Request $request, int $session): RedirectResponse
    {
        return $this->tryApp('hủy ca', function () use ($request, $session) {
            $input = $request->validate(['reason' => ['required', 'string', 'max:200']], ValidationMessages::ALL, ['reason' => 'lý do hủy']);
            $this->bookings->cancelSession($this->mine($session), $input['reason']);

            return $this->back($request, $session, 'Đã hủy ca và báo học viên.');
        });
    }

    /** @return Builder<TrainingSession> */
    private function visible(Teacher $teacher): Builder
    {
        return TrainingSession::query()->when($teacher->isManager(),
            fn (Builder $query) => $query->whereHas('teacher', fn (Builder $query) => $query->where('exam_school_id', $teacher->exam_school_id)),
            fn (Builder $query) => $query->where('teacher_id', $teacher->id));
    }

    private function mine(int $id): TrainingSession
    {
        return $this->teacher()->sessions()->findOrFail($id);
    }

    private function back(Request $request, int $session, string $status): RedirectResponse
    {
        return $this->done($request, 'teacher.sessions.show', ['session' => $session], $status);
    }
}
