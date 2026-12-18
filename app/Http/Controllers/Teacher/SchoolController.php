<?php

namespace App\Http\Controllers\Teacher;

use App\Enums\TeacherPosition;
use App\Enums\TeacherStatus;
use App\Enums\TrainingType;
use App\Models\Enrollment;
use App\Models\ExamSchool;
use App\Models\Teacher;
use App\Services\App\SchoolManagement;
use App\Services\App\SchoolResources;
use App\Services\App\TeacherTasks;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

/** Trang tổng quan và thông tin trường. Giáo viên dạy chỉ xem thông tin trường. */
class SchoolController extends TeacherWebController
{
    public function __construct(private SchoolManagement $management) {}

    public function home(TeacherTasks $tasks, SchoolResources $resources): View
    {
        return $this->tryAction('tải trang tổng quan', function () use ($tasks, $resources) {
            $teacher = $this->teacher();

            return view('teacher.home', [
                'teacher' => $teacher,
                'school' => $teacher->school,
                'tasks' => collect([...$this->webTasks($tasks->for($teacher)), ...($teacher->isManager() ? $resources->reminders($teacher) : [])])->sortByDesc('urgent')->values(),
                'today' => $teacher->sessions()->notCancelled()->whereDate('starts_at', today())->withCount('holdingBookings')->orderBy('starts_at')->get(),
            ] + ($teacher->isManager() ? $this->schoolStats($teacher->school) : []));
        });
    }

    public function show(): View
    {
        return $this->tryAction('tải thông tin trường', function () {
            $teacher = $this->teacher();

            return view('teacher.school', ['teacher' => $teacher, 'school' => $teacher->school, 'classes' => $this->management->classes($teacher->school)]);
        });
    }

    public function edit(): View
    {
        return $this->tryAction('mở form thông tin trường', fn () => view('teacher.school-form', ['school' => $this->teacher()->school]));
    }

    public function update(Request $request): RedirectResponse
    {
        return $this->tryApp('lưu thông tin trường', function () use ($request) {
            $this->management->updateSchool($this->teacher(), $request->all());

            return $this->done($request, 'teacher.school.edit', [], 'Đã lưu thông tin trường.');
        });
    }

    /** @return array<string, mixed> số liệu cả trường, chỉ cho điều hành */
    private function schoolStats(ExamSchool $school): array
    {
        $instructors = Teacher::query()->where('exam_school_id', $school->id)->where('position', TeacherPosition::Instructor)
            ->toBase()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return [
            'studying' => Enrollment::query()->where('exam_school_id', $school->id)->where('status', 'studying')->count(),
            'openCourses' => $school->trainingCourses()->where('is_open', true)->count(),
            'approvedTeachers' => (int) ($instructors[TeacherStatus::Approved->value] ?? 0),
            'pendingTeachers' => (int) ($instructors[TeacherStatus::Pending->value] ?? 0),
            'courses' => $school->trainingCourses()->where('is_open', true)->withCount(['enrollments', 'groups'])->orderBy('starts_on')->limit(5)->get(),
        ];
    }

    /**
     * Đổi đường dẫn màn app trong TeacherTasks thành trang web tương ứng.
     *
     * @param  list<array<string, mixed>>  $tasks
     * @return list<array<string, mixed>>
     */
    private function webTasks(array $tasks): array
    {
        return array_values(array_filter(array_map(function (array $task): ?array {
            [$url, $modal] = match ($task['key']) {
                'open_course' => [route('teacher.courses.create'), true],
                'course_program' => [route('teacher.courses.edit', Str::afterLast($task['link'], '/')), true],
                'student_setup' => [route('teacher.students.index', ['missing' => 1]), false],
                'bookings', 'results' => [route('teacher.sessions.show', Str::afterLast($task['link'], '/')), true],
                'theory' => [route('teacher.sessions.create', ['type' => TrainingType::Theory->value]), true],
                'sessions' => [route('teacher.sessions.create'), true],
                'teachers' => [route('teacher.teachers.index', ['status' => TeacherStatus::Pending->value]), false],
                default => [null, false],
            };

            return $url === null ? null : $task + ['url' => $url, 'modal' => $modal];
        }, $tasks)));
    }
}
