<?php

namespace App\Http\Controllers\Api\App;

use App\Http\Controllers\Api\ApiController;
use App\Http\Resources\App\SessionResource;
use App\Models\TrainingSession;
use App\Services\App\BookingService;
use App\Services\App\SchoolStudents;
use App\Services\App\TeacherSchedule;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/** Giáo viên khai, xem, kết thúc và hủy ca dạy. */
class TeacherSessionController extends ApiController
{
    public const RELATIONS = ['bookings.student.enrollment', 'bookings.latestResult'];

    public function __construct(private BookingService $bookings, private TeacherSchedule $schedule) {}

    public function index(Request $request): JsonResponse
    {
        return $this->attempt('tải ca dạy', function () use ($request) {
            $input = $this->input($request, ['from' => ['nullable', 'date_format:Y-m-d'], 'days' => ['nullable', 'integer', 'min:1', 'max:31']], ['from' => 'ngày bắt đầu', 'days' => 'số ngày']);
            $from = Carbon::parse($input['from'] ?? 'today')->startOfDay();

            return $this->success(SessionResource::collection(
                $this->teacher($request)->sessions()->notCancelled()
                    ->where('starts_at', '>=', $from)->where('starts_at', '<', $from->copy()->addDays((int) ($input['days'] ?? 7)))
                    ->with(self::RELATIONS)->withCount('holdingBookings')->orderBy('starts_at')->get(),
            ));
        });
    }

    public function store(Request $request): JsonResponse
    {
        return $this->attempt('khai ca', function () use ($request) {
            [$session, $assigned] = $this->schedule->open($this->teacher($request), $request->all());

            return $this->created(new SessionResource($session->load(self::RELATIONS)->loadCount('holdingBookings')), $assigned === 0 ? 'Đã khai ca. Học viên đặt được ngay.' : "Đã khai ca và xếp {$assigned} học viên, app đã báo lịch cho học viên.");
        });
    }

    public function show(Request $request, int $session): JsonResponse
    {
        return $this->attempt('tải ca dạy', fn () => $this->success(new SessionResource($this->find($request, $session))));
    }

    /** Học viên của trường mà giáo viên xếp lịch được. */
    public function candidates(Request $request, SchoolStudents $students): JsonResponse
    {
        return $this->attempt('tải học viên để xếp lịch', fn () => $this->success($students->all($this->teacher($request))->map($students->candidate(...))));
    }

    public function assign(Request $request, int $session): JsonResponse
    {
        return $this->attempt('xếp học viên vào ca', function () use ($request, $session) {
            $input = $this->input($request, ['student_ids' => ['required', 'array', 'min:1', 'max:100']] + TeacherSchedule::STUDENTS, ['student_ids' => 'học viên', 'student_ids.*' => 'học viên']);
            $count = $this->bookings->assign($this->teacher($request), $this->find($request, $session), array_map(intval(...), $input['student_ids']));

            return $this->success(new SessionResource($this->find($request, $session)), "Đã xếp {$count} học viên và báo lịch học.");
        });
    }

    public function attendance(Request $request, int $session): JsonResponse
    {
        return $this->attempt('điểm danh cả lớp', function () use ($request, $session) {
            $count = $this->bookings->attendFrom($this->find($request, $session), $request->all());

            return $this->success(new SessionResource($this->find($request, $session)), "Đã điểm danh {$count} học viên.");
        });
    }

    public function finish(Request $request, int $session): JsonResponse
    {
        return $this->attempt('kết thúc ca', function () use ($request, $session) {
            $model = $this->find($request, $session);
            $this->schedule->finish($model);

            return $this->success(new SessionResource($model), 'Đã kết thúc ca, hãy ghi kết quả buổi dạy.');
        });
    }

    public function cancel(Request $request, int $session): JsonResponse
    {
        return $this->attempt('hủy ca', function () use ($request, $session) {
            $input = $this->input($request, ['reason' => ['required', 'string', 'max:200']], ['reason' => 'lý do hủy']);

            return $this->success(new SessionResource($this->bookings->cancelSession($this->find($request, $session), $input['reason'])), 'Đã hủy ca và báo học viên.');
        });
    }

    private function find(Request $request, int $id): TrainingSession
    {
        return $this->teacher($request)->sessions()->with(self::RELATIONS)->withCount('holdingBookings')->findOrFail($id);
    }
}
