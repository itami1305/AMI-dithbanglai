<?php

namespace App\Http\Controllers\Teacher;

use App\Enums\TrainingCourseStatus;
use App\Models\TrainingCourse;
use App\Services\App\SchoolManagement;
use App\Services\App\TrainingRules;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Khóa đào tạo của trường, chỉ giáo viên điều hành. */
class CourseController extends TeacherWebController
{
    public function __construct(private SchoolManagement $management) {}

    public function index(Request $request): View
    {
        return $this->tryAction('tải danh sách khóa', function () use ($request) {
            $school = $this->teacher()->school;
            $term = trim((string) $request->query('q', ''));
            $status = TrainingCourseStatus::tryFrom((string) $request->query('status', ''));

            return view('teacher.courses', [
                'school' => $school,
                'term' => $term,
                'status' => $status,
                'counts' => $school->trainingCourses()->toBase()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
                'courses' => $school->trainingCourses()->withCount(['enrollments', 'groups'])
                    ->when($status, fn (Builder $query) => $query->where('status', $status))
                    ->when($term !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query->where('code', 'like', "%{$term}%")->orWhere('name', 'like', "%{$term}%")))
                    ->orderByDesc('is_open')->orderByDesc('starts_on')->paginate(20)->withQueryString(),
            ]);
        });
    }

    public function create(): View
    {
        return $this->tryAction('mở form tạo khóa', fn () => $this->form(new TrainingCourse));
    }

    public function edit(int $course): View
    {
        return $this->tryAction('mở khóa', fn () => $this->form($this->teacher()->school->trainingCourses()->withCount('enrollments')->findOrFail($course)));
    }

    public function store(Request $request): RedirectResponse
    {
        return $this->tryApp('tạo khóa', function () use ($request) {
            $course = $this->management->createCourse($this->teacher(), $request->all());

            return $this->done($request, 'teacher.courses.edit', ['course' => $course->id], "Đã tạo khóa {$course->code}.");
        });
    }

    public function update(Request $request, int $course): RedirectResponse
    {
        return $this->tryApp('lưu khóa', function () use ($request, $course) {
            $saved = $this->management->updateCourse($this->teacher(), $course, $request->all());

            return $this->done($request, 'teacher.courses.edit', ['course' => $saved->id], "Đã lưu khóa {$saved->code}.");
        });
    }

    private function form(TrainingCourse $course): View
    {
        $school = $this->teacher()->school;

        return view('teacher.course-form', [
            'course' => $course,
            'school' => $school,
            'registryCode' => $this->management->registryCode($school),
            'coursePrefix' => $this->management->coursePrefix($school),
            'programs' => $this->management->programs($school),
            'reportDue' => $course->exists && $course->program ? app(TrainingRules::class)->on($course->starts_on)->reportDueOn($course->program, $course->starts_on) : null,
        ]);
    }
}
