<?php

namespace App\Http\Controllers\Api\App;

use App\Enums\ExamEventStatus;
use App\Exceptions\ApiException;
use App\Http\Controllers\Api\ApiController;
use App\Http\Resources\App\ExamEventResource;
use App\Models\ExamEvent;
use App\Models\Student;
use App\Services\App\ExamRegistrar;
use App\Services\App\StudentProgress;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

/** Giáo viên tạo kỳ thi và xếp học viên của trường mình; kỳ thi chờ admin duyệt. */
class TeacherExamController extends ApiController
{
    private const RELATIONS = ['school', 'registrations.student.enrollment'];

    public function __construct(private ExamRegistrar $registrar, private StudentProgress $progress) {}

    public function index(Request $request): JsonResponse
    {
        return $this->attempt('tải lịch sát hạch', fn () => $this->success(ExamEventResource::collection(
            $this->query($request)->where('status', '!=', ExamEventStatus::Cancelled)->with(self::RELATIONS)->orderByDesc('starts_at')->limit(50)->get(),
        )));
    }

    public function store(Request $request): JsonResponse
    {
        return $this->attempt('tạo kỳ thi', function () use ($request) {
            $teacher = $this->teacher($request);
            $input = $this->input($request, [
                'name' => ['required', 'string', 'max:150'],
                'license_class_code' => ['required', Rule::in($teacher->license_classes)],
                'date' => ['required', 'date_format:Y-m-d'],
                'time' => ['required', 'date_format:H:i'],
                'location' => ['required', 'string', 'max:200'],
            ], ['name' => 'tên kỳ thi', 'license_class_code' => 'hạng thi', 'date' => 'ngày thi', 'time' => 'giờ thi', 'location' => 'địa điểm']);
            $start = Carbon::parse("{$input['date']} {$input['time']}");

            if ($start->isPast()) {
                throw new ApiException(422, 'validation_failed', 'Ngày thi phải sau thời điểm hiện tại.', ['date' => ['Ngày thi đã qua.']]);
            }
            $event = ExamEvent::create(['exam_school_id' => $teacher->exam_school_id, 'created_by_teacher_id' => $teacher->id, 'starts_at' => $start] + $input);

            return $this->created(new ExamEventResource($event->load(self::RELATIONS)), 'Đã tạo kỳ thi, chờ AMI duyệt.');
        });
    }

    public function candidates(Request $request, int $exam): JsonResponse
    {
        return $this->attempt('tải học viên xếp thi', function () use ($request, $exam) {
            $event = $this->query($request)->findOrFail($exam);
            $students = Student::query()->with('enrollment')
                ->whereHas('enrollment', fn ($query) => $query->where('exam_school_id', $event->exam_school_id)->where('license_class_code', $event->license_class_code)->whereIn('status', ['studying', 'completed']))
                ->whereDoesntHave('examRegistrations', fn ($query) => $query->where('exam_event_id', $event->id))
                ->orderBy('name')->limit(200)->get();

            return $this->success($students->map(function (Student $student) use ($event): array {
                [$blocking, $warnings] = collect($this->registrar->issues($event, $student))->partition('blocking');

                return [
                    'id' => $student->id,
                    'name' => $student->name,
                    'course_code' => $student->enrollment->course_code,
                    'percent' => $this->progress->summary($student)['percent'],
                    'issues' => $blocking->pluck('message'),
                    'warnings' => $warnings->pluck('message'),
                ];
            })->sortBy(fn (array $row): int => count($row['issues']))->values());
        });
    }

    public function addStudent(Request $request, int $exam): JsonResponse
    {
        return $this->attempt('xếp học viên vào kỳ thi', function () use ($request, $exam) {
            $input = $this->input($request, ['student_id' => ['required', 'integer']], ['student_id' => 'học viên']);
            $event = $this->query($request)->findOrFail($exam);
            if ($event->status !== ExamEventStatus::Pending) {
                throw new ApiException(409, 'exam_locked', 'Kỳ thi đã được duyệt. Muốn thêm học viên, hãy liên hệ AMI.');
            }
            $student = Student::query()->whereHas('enrollment', fn ($query) => $query->where('exam_school_id', $event->exam_school_id))->findOrFail((int) $input['student_id']);
            $this->registrar->register($event, $student);

            return $this->success(new ExamEventResource($event->load(self::RELATIONS)), "Đã thêm {$student->name} vào {$event->name}.");
        });
    }

    private function query(Request $request): mixed
    {
        return ExamEvent::query()->where('exam_school_id', $this->teacher($request)->exam_school_id);
    }
}
