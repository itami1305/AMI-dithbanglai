<?php

namespace App\Http\Controllers\Api\App;

use App\Enums\TrainingType;
use App\Exceptions\ApiException;
use App\Http\Controllers\Api\ApiController;
use App\Http\Resources\App\SessionResource;
use App\Models\Teacher;
use App\Models\TrainingSession;
use App\Services\App\BookingService;
use App\Services\App\SchoolStudents;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** Giáo viên khai, xem, kết thúc và hủy ca dạy. */
class TeacherSessionController extends ApiController
{
    public const RELATIONS = ['bookings.student.enrollment', 'bookings.latestResult'];

    private const STUDENTS = ['student_ids' => ['nullable', 'array', 'max:100'], 'student_ids.*' => ['integer', 'distinct']];

    public function __construct(private BookingService $bookings) {}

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
            $input = $this->input($request, [
                'type' => ['required', Rule::enum(TrainingType::class)],
                'content' => ['nullable', 'string', 'max:200'],
                'location' => ['required', 'string', 'max:200'],
                'date' => ['required', 'date_format:Y-m-d'],
                'start' => ['required', 'date_format:H:i'],
                'end' => ['required', 'date_format:H:i'],
                'capacity' => ['required', 'integer', 'min:1', 'max:'.(TrainingType::tryFrom($request->string('type')->value()) ?? TrainingType::Yard)->maxSeats()],
                ...self::STUDENTS,
                'cancel_hours' => ['required', 'integer', 'min:1', 'max:48'],
            ], ['type' => 'loại buổi', 'content' => 'nội dung', 'location' => 'địa điểm', 'date' => 'ngày', 'start' => 'giờ bắt đầu', 'end' => 'giờ kết thúc', 'capacity' => 'sức chứa', 'cancel_hours' => 'hạn hủy', 'student_ids' => 'học viên', 'student_ids.*' => 'học viên']);
            $start = Carbon::parse("{$input['date']} {$input['start']}");
            $end = Carbon::parse("{$input['date']} {$input['end']}");

            if ($end->lessThanOrEqualTo($start)) {
                throw new ApiException(422, 'validation_failed', 'Giờ kết thúc phải sau giờ bắt đầu.', ['end' => ['Giờ kết thúc phải sau giờ bắt đầu.']]);
            }
            if ($start->isPast()) {
                throw new ApiException(422, 'validation_failed', 'Ca học phải bắt đầu sau thời điểm hiện tại.', ['start' => ['Giờ bắt đầu đã qua.']]);
            }

            $chosen = array_map(intval(...), $input['student_ids'] ?? []);
            $session = DB::transaction(function () use ($request, $input, $chosen, $start, $end): TrainingSession {
                $teacher = Teacher::query()->lockForUpdate()->findOrFail($this->teacher($request)->id);
                if ($this->bookings->teacherHasOverlap($teacher, $start, $end)) {
                    throw new ApiException(409, 'session_overlap', 'Bạn đã có ca khác trùng khoảng giờ này.');
                }

                $session = $teacher->sessions()->create(['starts_at' => $start, 'ends_at' => $end] + Arr::except($input, 'student_ids'));
                if ($chosen !== []) {
                    $this->bookings->assign($teacher, $session, $chosen);
                }

                return $session;
            })->refresh();

            return $this->created(new SessionResource($session->load(self::RELATIONS)->loadCount('holdingBookings')), $chosen === [] ? 'Đã khai ca. Học viên đặt được ngay.' : 'Đã khai ca và xếp '.count($chosen).' học viên, app đã báo lịch cho học viên.');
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
            $input = $this->input($request, ['student_ids' => ['required', 'array', 'min:1', 'max:100']] + self::STUDENTS, ['student_ids' => 'học viên', 'student_ids.*' => 'học viên']);
            $count = $this->bookings->assign($this->teacher($request), $this->find($request, $session), array_map(intval(...), $input['student_ids']));

            return $this->success(new SessionResource($this->find($request, $session)), "Đã xếp {$count} học viên và báo lịch học.");
        });
    }

    public function attendance(Request $request, int $session): JsonResponse
    {
        return $this->attempt('điểm danh cả lớp', function () use ($request, $session) {
            $input = $this->input($request, [
                'hours' => ['required', 'numeric', 'gt:0', 'max:24'],
                'absent' => ['present', 'array'],
                'absent.*' => ['integer'],
                'comment' => ['nullable', 'string', 'max:1000'],
            ], ['hours' => 'giờ học', 'absent' => 'học viên vắng', 'absent.*' => 'học viên vắng', 'comment' => 'nhận xét']);
            $count = $this->bookings->attendance($this->find($request, $session), (float) $input['hours'], array_map(intval(...), $input['absent']), $input['comment'] ?? null);

            return $this->success(new SessionResource($this->find($request, $session)), "Đã điểm danh {$count} học viên.");
        });
    }

    public function finish(Request $request, int $session): JsonResponse
    {
        return $this->attempt('kết thúc ca', function () use ($request, $session) {
            $model = $this->find($request, $session);
            if ($model->state() !== 'in_progress') {
                throw new ApiException(409, 'session_not_running', 'Chỉ kết thúc được ca đang diễn ra.');
            }
            $model->update(['finished_at' => now()]);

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
