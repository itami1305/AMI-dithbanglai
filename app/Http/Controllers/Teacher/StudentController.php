<?php

namespace App\Http\Controllers\Teacher;

use App\Models\SessionBooking;
use App\Models\Student;
use App\Models\Teacher;
use App\Services\App\SchoolManagement;
use App\Services\App\SchoolStudents;
use App\Services\App\StudentProgress;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Học viên đang học của trường. Giáo viên dạy chỉ thấy đúng hạng mình dạy, không có số điện thoại và trang chi tiết. */
class StudentController extends TeacherWebController
{
    public function __construct(private SchoolManagement $management, private SchoolStudents $students) {}

    public function index(Request $request): View
    {
        return $this->tryAction('tải danh sách học viên', function () use ($request) {
            $teacher = $this->teacher();
            $isManager = $teacher->isManager();
            $filters = [
                'q' => trim((string) $request->query('q', '')),
                'class' => (string) $request->query('class', ''),
                'course' => $isManager ? (int) $request->query('course', 0) : 0,
                'missing' => $isManager && $request->boolean('missing'),
            ];
            $courses = $this->management->openCourses($teacher);
            $page = $this->filtered($teacher, $filters)
                ->with(['enrollment.trainingCourse', 'bookings.session', 'bookings.latestResult'])
                ->join('enrollments', 'enrollments.student_id', '=', 'students.id')->select('students.*')
                ->orderByDesc('enrollments.created_at')->orderByDesc('students.id')->paginate(20)->withQueryString();

            return view('teacher.students', [
                'isManager' => $isManager,
                'filters' => $filters,
                'total' => $this->students->query($teacher)->count(),
                'missingTotal' => $isManager ? $this->missing($this->students->query($teacher))->count() : 0,
                'classes' => $isManager ? $this->management->classes($teacher->school) : ($teacher->license_classes ?? []),
                'courses' => $isManager ? $teacher->school->trainingCourses()->orderByDesc('starts_on')->get(['id', 'code', 'name']) : collect(),
                'students' => $page->through(fn (Student $student): array => $isManager ? $this->students->row($student, $courses) : $this->students->candidate($student)),
            ]);
        });
    }

    public function show(int $student, StudentProgress $progress): View
    {
        return $this->tryAction('mở hồ sơ học viên', function () use ($student, $progress) {
            $teacher = $this->teacher();
            $model = $this->students->query($teacher)->with(['enrollment.trainingCourse', 'bookings.session.teacher', 'bookings.latestResult'])->findOrFail($student);
            $row = $this->students->row($model, $this->management->openCourses($teacher));

            return view('teacher.student', [
                'student' => $model,
                'enrollment' => $model->enrollment,
                'row' => $row,
                'milestones' => $progress->milestones($model, $row),
                'bookings' => $model->bookings->sortByDesc(fn (SessionBooking $booking) => $booking->session->starts_at)->take(8),
            ]);
        });
    }

    public function setup(Request $request, int $student): RedirectResponse
    {
        return $this->tryApp('bổ sung ghi danh', function () use ($request, $student) {
            $model = $this->management->setupStudent($this->teacher(), $student, $request->all());

            return $this->done($request, 'teacher.students.show', ['student' => $model->id], "Đã lưu ghi danh của {$model->name}.");
        });
    }

    /**
     * @param  array{q: string, class: string, course: int, missing: bool}  $filters
     * @return Builder<Student>
     */
    private function filtered(Teacher $teacher, array $filters): Builder
    {
        return $this->students->query($teacher)
            ->when($filters['q'] !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->where('students.name', 'like', "%{$filters['q']}%")
                ->orWhereHas('enrollment', fn (Builder $query) => $query->where('course_code', 'like', "%{$filters['q']}%"))
                // Giáo viên dạy không được xem số điện thoại nên cũng không tìm theo số được.
                ->when($teacher->isManager(), fn (Builder $query) => $query->orWhere('students.phone', 'like', "%{$filters['q']}%"))))
            ->when($filters['class'] !== '', fn (Builder $query) => $query->whereHas('enrollment', fn (Builder $query) => $query->where('license_class_code', $filters['class'])))
            ->when($filters['course'] > 0, fn (Builder $query) => $query->whereHas('enrollment', fn (Builder $query) => $query->where('training_course_id', $filters['course'])))
            ->when($filters['missing'], fn (Builder $query) => $this->missing($query));
    }

    /**
     * Còn thiếu khóa hoặc chương trình, cùng điều kiện với SchoolStudents::missing().
     *
     * @param  Builder<Student>  $query
     * @return Builder<Student>
     */
    private function missing(Builder $query): Builder
    {
        return $query->whereHas('enrollment', fn (Builder $query) => $query->where(fn (Builder $query) => $query->whereNull('training_course_id')->orWhereNull('program')));
    }
}
