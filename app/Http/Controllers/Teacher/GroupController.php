<?php

namespace App\Http\Controllers\Teacher;

use App\Models\TrainingCourse;
use App\Models\TrainingGroup;
use App\Services\App\SchoolResources;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Lớp trong một khóa, chỉ giáo viên điều hành. */
class GroupController extends TeacherWebController
{
    public function __construct(private SchoolResources $resources) {}

    public function index(int $course): View
    {
        return $this->tryAction('tải lớp của khóa', function () use ($course) {
            $model = $this->course($course);

            return view('teacher.groups', [
                'course' => $model,
                'groups' => $model->groups()->with('teacher:id,name')->withCount(['enrollments' => fn ($query) => $query->where('status', 'studying')])->get(),
                'enrollments' => $model->enrollments()->where('status', 'studying')->with(['student:id,name', 'trainingGroup:id,name'])->get()->sortBy(fn ($enrollment): string => ($enrollment->trainingGroup?->name ?? '').'|'.$enrollment->student->name)->values(),
            ]);
        });
    }

    public function create(int $course): View
    {
        return $this->tryAction('mở form lớp', fn () => $this->form($this->course($course), new TrainingGroup));
    }

    public function edit(int $course, int $group): View
    {
        return $this->tryAction('mở lớp', function () use ($course, $group) {
            $model = $this->course($course);

            return $this->form($model, $model->groups()->findOrFail($group));
        });
    }

    public function store(Request $request, int $course): RedirectResponse
    {
        return $this->tryApp('tạo lớp', fn () => $this->back($request, $course, "Đã tạo {$this->resources->saveGroup($this->teacher(), $this->course($course), $request->all())->name}."));
    }

    public function update(Request $request, int $course, int $group): RedirectResponse
    {
        return $this->tryApp('lưu lớp', fn () => $this->back($request, $course, "Đã lưu {$this->resources->saveGroup($this->teacher(), $this->course($course), $request->all(), $group)->name}."));
    }

    public function destroy(Request $request, int $course, int $group): RedirectResponse
    {
        return $this->tryApp('xóa lớp', fn () => $this->back($request, $course, "Đã xóa {$this->resources->deleteGroup($this->course($course), $group)->name}."));
    }

    public function assign(Request $request, int $course): RedirectResponse
    {
        return $this->tryApp('xếp lớp', fn () => $this->back($request, $course, "Đã chuyển {$this->resources->assignGroup($this->course($course), $request->all())} học viên."));
    }

    private function form(TrainingCourse $course, TrainingGroup $group): View
    {
        return view('teacher.group-form', ['course' => $course, 'group' => $group, 'teachers' => $this->resources->teachers($this->teacher())]);
    }

    private function course(int $id): TrainingCourse
    {
        return $this->teacher()->school->trainingCourses()->findOrFail($id);
    }

    private function back(Request $request, int $course, string $status): RedirectResponse
    {
        return $this->done($request, 'teacher.groups.index', ['course' => $course], $status);
    }
}
