<?php

namespace App\Http\Controllers\Api\App;

use App\Enums\ExamEventStatus;
use App\Http\Controllers\Api\ApiController;
use App\Http\Resources\App\ExamEventResource;
use App\Models\ExamEvent;
use App\Services\App\ExamProposals;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Giáo viên tạo kỳ thi và xếp học viên của trường mình; kỳ thi chờ admin duyệt. */
class TeacherExamController extends ApiController
{
    private const RELATIONS = ['school', 'registrations.student.enrollment'];

    public function __construct(private ExamProposals $proposals) {}

    public function index(Request $request): JsonResponse
    {
        return $this->attempt('tải lịch sát hạch', fn () => $this->success(ExamEventResource::collection(
            $this->query($request)->where('status', '!=', ExamEventStatus::Cancelled)->with(self::RELATIONS)->orderByDesc('starts_at')->limit(50)->get(),
        )));
    }

    public function store(Request $request): JsonResponse
    {
        return $this->attempt('tạo kỳ thi', function () use ($request) {
            $event = $this->proposals->create($this->teacher($request), $request->all());

            return $this->created(new ExamEventResource($event->load(self::RELATIONS)), 'Đã tạo kỳ thi, chờ AMI duyệt.');
        });
    }

    public function candidates(Request $request, int $exam): JsonResponse
    {
        return $this->attempt('tải học viên xếp thi', fn () => $this->success($this->proposals->candidates($this->query($request)->findOrFail($exam))));
    }

    public function addStudent(Request $request, int $exam): JsonResponse
    {
        return $this->attempt('xếp học viên vào kỳ thi', function () use ($request, $exam) {
            $input = $this->input($request, ['student_id' => ['required', 'integer']], ['student_id' => 'học viên']);
            $event = $this->query($request)->findOrFail($exam);
            $student = $this->proposals->addStudent($event, (int) $input['student_id']);

            return $this->success(new ExamEventResource($event->load(self::RELATIONS)), "Đã thêm {$student->name} vào {$event->name}.");
        });
    }

    /** @return Builder<ExamEvent> */
    private function query(Request $request): Builder
    {
        return $this->proposals->query($this->teacher($request));
    }
}
