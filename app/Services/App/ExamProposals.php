<?php

namespace App\Services\App;

use App\Enums\ExamEventStatus;
use App\Exceptions\ApiException;
use App\Models\ExamEvent;
use App\Models\Student;
use App\Models\Teacher;
use App\Support\ValidationMessages;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/** Giáo viên đề xuất kỳ sát hạch cho trường mình và xếp học viên; AMI duyệt. Dùng chung cho app và trang web. */
class ExamProposals
{
    public function __construct(private ExamRegistrar $registrar, private StudentProgress $progress, private SchoolManagement $management) {}

    /** @return Builder<ExamEvent> */
    public function query(Teacher $teacher): Builder
    {
        return ExamEvent::query()->where('exam_school_id', $teacher->exam_school_id);
    }

    /** @return list<string> hạng được đề xuất: điều hành theo trường, giáo viên dạy theo hạng mình dạy */
    public function classes(Teacher $teacher): array
    {
        return $teacher->isManager() ? $this->management->classes($teacher->school) : ($teacher->license_classes ?? []);
    }

    /** @param  array<string, mixed>  $input */
    public function create(Teacher $teacher, array $input): ExamEvent
    {
        $data = Validator::make($input, [
            'name' => ['required', 'string', 'max:150'],
            'license_class_code' => ['required', Rule::in($this->classes($teacher))],
            'date' => ['required', 'date_format:Y-m-d'],
            'time' => ['required', 'date_format:H:i'],
            'location' => ['required', 'string', 'max:200'],
        ], ValidationMessages::ALL, ['name' => 'tên kỳ thi', 'license_class_code' => 'hạng thi', 'date' => 'ngày thi', 'time' => 'giờ thi', 'location' => 'địa điểm'])->validate();
        $start = Carbon::parse("{$data['date']} {$data['time']}");
        if ($start->isPast()) {
            throw new ApiException(422, 'validation_failed', 'Ngày thi phải sau thời điểm hiện tại.', ['date' => ['Ngày thi đã qua.']]);
        }

        return ExamEvent::create(['exam_school_id' => $teacher->exam_school_id, 'created_by_teacher_id' => $teacher->id, 'starts_at' => $start] + $data);
    }

    /**
     * Học viên đúng trường, đúng hạng, chưa có trong kỳ thi; người đủ điều kiện trước.
     *
     * @return Collection<int, array{id: int, name: string, course_code: string|null, percent: int, issues: Collection<int, string>, warnings: Collection<int, string>}>
     */
    public function candidates(ExamEvent $event): Collection
    {
        $students = Student::query()->with('enrollment')
            ->whereHas('enrollment', fn ($query) => $query->where('exam_school_id', $event->exam_school_id)->where('license_class_code', $event->license_class_code)->whereIn('status', ['studying', 'completed']))
            ->whereDoesntHave('examRegistrations', fn ($query) => $query->where('exam_event_id', $event->id))
            ->orderBy('name')->limit(200)->get();

        return $students->toBase()->map(function (Student $student) use ($event): array {
            [$blocking, $warnings] = collect($this->registrar->issues($event, $student))->partition('blocking');

            return [
                'id' => $student->id,
                'name' => $student->name,
                'course_code' => $student->enrollment->course_code,
                'percent' => $this->progress->summary($student)['percent'],
                'issues' => $blocking->pluck('message'),
                'warnings' => $warnings->pluck('message'),
            ];
        })->sortBy(fn (array $row): int => count($row['issues']))->values();
    }

    public function addStudent(ExamEvent $event, int $studentId): Student
    {
        if ($event->status !== ExamEventStatus::Pending) {
            throw new ApiException(409, 'exam_locked', 'Kỳ thi đã được duyệt. Muốn thêm học viên, hãy liên hệ AMI.');
        }
        $student = Student::query()->whereHas('enrollment', fn ($query) => $query->where('exam_school_id', $event->exam_school_id))->findOrFail($studentId);
        $this->registrar->register($event, $student);

        return $student;
    }
}
