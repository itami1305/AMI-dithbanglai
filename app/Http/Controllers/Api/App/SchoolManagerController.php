<?php

namespace App\Http\Controllers\Api\App;

use App\Enums\TeacherPosition;
use App\Enums\TeacherStatus;
use App\Http\Controllers\Api\ApiController;
use App\Http\Resources\App\TrainingCourseResource;
use App\Models\Enrollment;
use App\Models\ExamSchool;
use App\Models\Student;
use App\Models\Teacher;
use App\Services\App\SchoolManagement;
use App\Services\App\SchoolStudents;
use App\Services\App\TeacherApproval;
use App\Support\VietnamAddress;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Giáo viên điều hành: thông tin trường, khóa đào tạo và duyệt giáo viên dạy; giáo viên dạy chỉ xem thông tin trường. Mọi truy vấn giới hạn trong trường của người gọi. */
class SchoolManagerController extends ApiController
{
    public function __construct(private SchoolManagement $management) {}

    public function show(Request $request): JsonResponse
    {
        return $this->attempt('tải thông tin trường', fn () => $this->success($this->detail($this->teacher($request))));
    }

    public function update(Request $request): JsonResponse
    {
        return $this->attempt('lưu thông tin trường', function () use ($request) {
            $teacher = $this->teacher($request);
            $this->management->updateSchool($teacher, $request->all());

            return $this->success($this->detail($teacher), 'Đã lưu thông tin trường.');
        });
    }

    public function provinces(): JsonResponse
    {
        return $this->attempt('tải tỉnh/thành', fn () => $this->success($this->choices(VietnamAddress::provinces())));
    }

    public function wards(Request $request): JsonResponse
    {
        return $this->attempt('tải xã/phường', function () use ($request) {
            $input = $this->input($request, ['province' => ['required', 'string', 'max:10']], ['province' => 'tỉnh/thành']);

            return $this->success($this->choices(VietnamAddress::wards($input['province'])));
        });
    }

    public function courses(Request $request): JsonResponse
    {
        return $this->attempt('tải danh sách khóa', fn () => $this->success(TrainingCourseResource::collection(
            $this->school($request)->trainingCourses()->withCount('enrollments')->orderByDesc('is_open')->orderByDesc('starts_on')->get(),
        )));
    }

    public function storeCourse(Request $request): JsonResponse
    {
        return $this->attempt('tạo khóa', function () use ($request) {
            $course = $this->management->createCourse($this->teacher($request), $request->all());

            return $this->created(new TrainingCourseResource($course), "Đã tạo khóa {$course->code}.");
        });
    }

    public function updateCourse(Request $request, int $course): JsonResponse
    {
        return $this->attempt('lưu khóa', function () use ($request, $course) {
            $saved = $this->management->updateCourse($this->teacher($request), $course, $request->all());

            return $this->success(new TrainingCourseResource($saved->loadCount('enrollments')), "Đã lưu khóa {$saved->code}.");
        });
    }

    public function students(Request $request, SchoolStudents $students): JsonResponse
    {
        return $this->attempt('tải học viên của trường', function () use ($request, $students) {
            $teacher = $this->teacher($request);
            $courses = $this->management->openCourses($teacher);

            return $this->success($students->all($teacher)->map(fn (Student $student): array => $students->row($student, $courses)));
        });
    }

    /** Điều hành chỉ bổ sung khóa, chương trình còn thiếu; đã đủ rồi thì AMI đổi. */
    public function setupStudent(Request $request, int $student, SchoolStudents $students): JsonResponse
    {
        return $this->attempt('bổ sung ghi danh', function () use ($request, $student, $students) {
            $teacher = $this->teacher($request);
            $model = $this->management->setupStudent($teacher, $student, $request->all());

            return $this->success($students->row($model, $this->management->openCourses($teacher)), "Đã lưu ghi danh của {$model->name}.");
        });
    }

    public function teachers(Request $request, TeacherApproval $approval): JsonResponse
    {
        return $this->attempt('tải giáo viên của trường', function () use ($request, $approval) {
            $manager = $this->teacher($request);
            $teachers = $this->management->teachers($manager)->get();

            return $this->success($teachers->map(fn (Teacher $teacher): array => $this->teacherRow($manager, $teacher, $approval)));
        });
    }

    public function reviewTeacher(Request $request, int $teacher, TeacherApproval $approval): JsonResponse
    {
        return $this->attempt('duyệt giáo viên', function () use ($request, $teacher, $approval) {
            $manager = $this->teacher($request);
            $model = $this->management->reviewTeacher($manager, $teacher, $request->all());

            return $this->success($this->teacherRow($manager, $model, $approval), $model->isApproved() ? "Đã duyệt {$model->name}." : "Đã từ chối {$model->name}.");
        });
    }

    private function school(Request $request): ExamSchool
    {
        return $this->teacher($request)->school;
    }

    /** @return array<string, mixed> */
    private function detail(Teacher $teacher): array
    {
        $school = $teacher->school;
        $canManage = $teacher->isManager();

        return $school->only([...SchoolManagement::EDITABLE, 'id', 'name', 'province_code', 'ward_id', 'address_detail', 'training_license_no', 'registry_code']) + [
            'type_label' => $school->type->label(),
            'address' => $school->fullAddress(),
            'training_license_expires_at' => $school->training_license_expires_at?->toDateString(),
            'training_license_issuer' => $school->training_license_issuer,
            'training_license_issued_at' => $school->training_license_issued_at?->toDateString(),
            'license_classes' => $this->management->classes($school),
            'programs' => $this->management->programs($school),
            'students' => ! $canManage ? 0 : Enrollment::query()->where('exam_school_id', $school->id)->where('status', 'studying')->count(),
            'open_courses' => $school->trainingCourses()->where('is_open', true)->count(),
            'can_manage' => $canManage,
            'pending_teachers' => ! $canManage ? 0 : Teacher::query()->where('exam_school_id', $school->id)->where('position', TeacherPosition::Instructor)->where('status', TeacherStatus::Pending)->count(),
        ];
    }

    /** @return array<string, mixed> */
    private function teacherRow(Teacher $manager, Teacher $teacher, TeacherApproval $approval): array
    {
        return [
            'id' => $teacher->id,
            'name' => $teacher->name,
            'phone' => $teacher->phone,
            'position_label' => $teacher->position->label(),
            'license_classes' => $teacher->license_classes,
            'status' => $teacher->status->value,
            'status_label' => $teacher->status->label(),
            'status_note' => $teacher->status_note,
            'can_review' => $approval->managerMay($manager, $teacher),
        ];
    }

    /**
     * @param  array<string, string>  $items
     * @return list<array{code: string, name: string}>
     */
    private function choices(array $items): array
    {
        return array_map(fn (int|string $code, string $name): array => ['code' => (string) $code, 'name' => $name], array_keys($items), array_values($items));
    }
}
