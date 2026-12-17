<?php

namespace App\Http\Controllers\Api\App;

use App\Enums\TeacherPosition;
use App\Enums\TeacherStatus;
use App\Enums\TrainingCourseStatus;
use App\Enums\TrainingProgram;
use App\Exceptions\ApiException;
use App\Http\Controllers\Api\ApiController;
use App\Http\Resources\App\TrainingCourseResource;
use App\Models\Enrollment;
use App\Models\ExamSchool;
use App\Models\LicenseClass;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\TrainingCourse;
use App\Services\App\EnrollmentCourses;
use App\Services\App\SchoolStudents;
use App\Services\App\TeacherApproval;
use App\Services\App\TrainingRules;
use App\Support\VietnamAddress;
use Closure;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Giáo viên điều hành: thông tin trường, khóa đào tạo và duyệt giáo viên dạy; giáo viên dạy chỉ xem thông tin trường. Mọi truy vấn giới hạn trong trường của người gọi. */
class SchoolManagerController extends ApiController
{
    /** Giấy phép, tên, loại và trạng thái trường không nằm ở đây: chỉ admin đối chiếu và sửa. */
    private const EDITABLE = ['phone', 'email', 'website', 'representative', 'yard_area', 'practice_vehicle_count', 'simulator_count', 'theory_teacher_count', 'practice_teacher_count', 'has_dat'];

    public function show(Request $request): JsonResponse
    {
        return $this->attempt('tải thông tin trường', fn () => $this->success($this->detail($this->teacher($request))));
    }

    public function update(Request $request): JsonResponse
    {
        return $this->attempt('lưu thông tin trường', function () use ($request) {
            $count = ['nullable', 'integer', 'min:0', 'max:65535'];
            $input = $this->input($request, [
                'phone' => ['nullable', 'string', 'max:30'],
                'email' => ['nullable', 'email', 'max:150'],
                'website' => ['nullable', 'url', 'max:200'],
                'representative' => ['nullable', 'string', 'max:100'],
                'yard_area' => ['nullable', 'integer', 'min:0', 'max:10000000'],
                'practice_vehicle_count' => $count,
                'simulator_count' => $count,
                'theory_teacher_count' => $count,
                'practice_teacher_count' => $count,
                'has_dat' => ['required', 'boolean'],
            ] + VietnamAddress::rules(true), [
                'phone' => 'số điện thoại', 'email' => 'email', 'website' => 'website', 'representative' => 'người đại diện',
                'yard_area' => 'diện tích sân tập', 'practice_vehicle_count' => 'số xe tập lái', 'simulator_count' => 'số cabin học lái',
                'theory_teacher_count' => 'số giáo viên lý thuyết', 'practice_teacher_count' => 'số giáo viên thực hành', 'has_dat' => 'thiết bị DAT',
                'province_code' => 'tỉnh/thành', 'ward_id' => 'xã/phường', 'address_detail' => 'địa chỉ chi tiết',
            ]);
            $teacher = $this->teacher($request);
            $teacher->school->update(array_intersect_key($input, array_flip(self::EDITABLE)) + VietnamAddress::attributes($input));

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
            $school = $this->school($request);
            if (! $school->type->trains()) {
                throw new ApiException(409, 'school_not_training', 'Trường này chỉ đăng ký sát hạch nên không mở khóa đào tạo được.');
            }
            $data = $this->courseInput($request, $school);
            $course = $this->uniqueCode(fn () => $school->trainingCourses()->create($data + ['created_by_teacher_id' => $this->teacher($request)->id]));

            return $this->created(new TrainingCourseResource($course), "Đã tạo khóa {$course->code}.");
        });
    }

    public function updateCourse(Request $request, int $course): JsonResponse
    {
        return $this->attempt('lưu khóa', function () use ($request, $course) {
            $school = $this->school($request);
            $saved = $this->uniqueCode(fn () => DB::transaction(function () use ($request, $school, $course): TrainingCourse {
                $model = $school->trainingCourses()->lockForUpdate()->findOrFail($course);
                $data = $this->courseInput($request, $school, $model);
                $enrollments = $model->enrollments()->get();

                $changed = $data['license_class_code'] !== $model->license_class_code || ($model->program !== null && $data['program'] !== $model->program->value);
                if ($enrollments->isNotEmpty() && $changed) {
                    throw new ApiException(409, 'course_in_use', 'Khóa đã có học viên nên không đổi được hạng.');
                }
                $model->update($data);
                // Mã khóa được chép vào ghi danh để hiển thị, đổi mã thì cập nhật theo.
                $enrollments->each(fn (Enrollment $enrollment) => $enrollment->update(['course_code' => $model->code]));
                app(EnrollmentCourses::class)->fillProgram($model);

                return $model;
            }));

            return $this->success(new TrainingCourseResource($saved->loadCount('enrollments')), "Đã lưu khóa {$saved->code}.");
        });
    }

    public function students(Request $request, SchoolStudents $students): JsonResponse
    {
        return $this->attempt('tải học viên của trường', function () use ($request, $students) {
            $teacher = $this->teacher($request);
            $courses = $this->openCourses($teacher);

            return $this->success($students->all($teacher)->map(fn (Student $student): array => $students->row($student, $courses)));
        });
    }

    /** Điều hành chỉ bổ sung khóa, chương trình còn thiếu; đã đủ rồi thì AMI đổi. */
    public function setupStudent(Request $request, int $student, SchoolStudents $students, EnrollmentCourses $courses): JsonResponse
    {
        return $this->attempt('bổ sung ghi danh', function () use ($request, $student, $students, $courses) {
            $input = $this->input($request, ['training_course_id' => ['nullable', 'integer'], 'program' => ['nullable', Rule::enum(TrainingProgram::class)]], ['training_course_id' => 'khóa', 'program' => 'chương trình đào tạo']);
            $teacher = $this->teacher($request);
            $model = $students->query($teacher)->findOrFail($student);
            DB::transaction(function () use ($model, $students, $courses, $input): void {
                $enrollment = $model->enrollment()->lockForUpdate()->firstOrFail();
                if ($students->missing($enrollment) === []) {
                    throw new ApiException(409, 'enrollment_complete', 'Học viên đã có khóa và chương trình. Cần đổi thì liên hệ AMI.');
                }
                $enrollment->update($courses->resolve([
                    'training_course_id' => $enrollment->training_course_id ?? $input['training_course_id'] ?? null,
                    'program' => $enrollment->program?->value ?? $input['program'] ?? null,
                ] + $enrollment->only(['exam_school_id', 'license_class_code']), $enrollment));
            });

            return $this->success($students->row($model->refresh(), $this->openCourses($teacher)), "Đã lưu ghi danh của {$model->name}.");
        });
    }

    /** @return Collection<int, TrainingCourse> */
    private function openCourses(Teacher $teacher): Collection
    {
        return $teacher->school->trainingCourses()->where('is_open', true)->orderBy('starts_on')->get();
    }

    public function teachers(Request $request, TeacherApproval $approval): JsonResponse
    {
        return $this->attempt('tải giáo viên của trường', function () use ($request, $approval) {
            $manager = $this->teacher($request);
            $teachers = Teacher::query()->where('exam_school_id', $manager->exam_school_id)->whereKeyNot($manager->id)
                ->orderByRaw("case when status = 'pending' then 0 else 1 end")->orderBy('name')->get();

            return $this->success($teachers->map(fn (Teacher $teacher): array => $this->teacherRow($manager, $teacher, $approval)));
        });
    }

    public function reviewTeacher(Request $request, int $teacher, TeacherApproval $approval): JsonResponse
    {
        return $this->attempt('duyệt giáo viên', function () use ($request, $teacher, $approval) {
            $input = $this->input($request, [
                'status' => ['required', Rule::in([TeacherStatus::Approved->value, TeacherStatus::Rejected->value])],
                'reason' => ['nullable', 'required_if:status,rejected', 'string', 'max:255'],
            ], ['status' => 'kết quả', 'reason' => 'lý do']);
            $manager = $this->teacher($request);
            $status = TeacherStatus::from($input['status']);
            $model = DB::transaction(function () use ($manager, $teacher, $approval, $status, $input): Teacher {
                $model = Teacher::query()->where('exam_school_id', $manager->exam_school_id)->lockForUpdate()->findOrFail($teacher);
                $approval->decide($model, $manager, $status, $input['reason'] ?? null);

                return $model;
            });

            return $this->success($this->teacherRow($manager, $model, $approval), $status === TeacherStatus::Approved ? "Đã duyệt {$model->name}." : "Đã từ chối {$model->name}.");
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

        return $school->only([...self::EDITABLE, 'id', 'name', 'province_code', 'ward_id', 'address_detail', 'training_license_no', 'registry_code']) + [
            'type_label' => $school->type->label(),
            'address' => $school->fullAddress(),
            'training_license_expires_at' => $school->training_license_expires_at?->toDateString(),
            'training_license_issuer' => $school->training_license_issuer,
            'training_license_issued_at' => $school->training_license_issued_at?->toDateString(),
            'license_classes' => $this->classes($school),
            'programs' => $this->programs($school),
            'students' => ! $canManage ? 0 : Enrollment::query()->where('exam_school_id', $school->id)->where('status', 'studying')->count(),
            'open_courses' => $school->trainingCourses()->where('is_open', true)->count(),
            'can_manage' => $canManage,
            'pending_teachers' => ! $canManage ? 0 : Teacher::query()->where('exam_school_id', $school->id)->where('position', TeacherPosition::Instructor)->where('status', TeacherStatus::Pending)->count(),
        ];
    }

    /**
     * Hạng được mở khóa: theo giấy phép admin đã khai, chưa khai thì mọi hạng.
     *
     * @return list<string>
     */
    private function classes(ExamSchool $school): array
    {
        $codes = $school->licenseClasses()->pluck('code');

        return ($codes->isEmpty() ? LicenseClass::query()->orderBy('sort_order')->pluck('code') : $codes)->values()->all();
    }

    /**
     * Chương trình được mở khóa, theo các hạng của trường.
     *
     * @return list<array<string, mixed>>
     */
    private function programs(ExamSchool $school): array
    {
        $rules = app(TrainingRules::class);
        $set = $rules->current();

        return array_map(fn (TrainingProgram $program): array => [
            'value' => $program->value,
            'label' => $program->label(),
            'license_class' => $program->licenseClass(),
            'is_upgrade' => $program->isUpgrade(),
            'is_motorcycle' => $program->isMotorcycle(),
            'max_days' => $rules->widestMaxDays($program),
            ...$set->minimum($program),
        ], TrainingProgram::forClasses($this->classes($school)));
    }

    /**
     * Thông tin khóa theo Báo cáo đăng ký khóa (Mẫu số 01), Kế hoạch đào tạo (Mẫu số 03) của Thông tư 14/2025/TT-BXD và lịch hiện cho học viên.
     *
     * @return array<string, mixed>
     */
    private function courseInput(Request $request, ExamSchool $school, ?TrainingCourse $course = null): array
    {
        $allowed = [...array_column($this->programs($school), 'value'), ...array_filter([$course?->program?->value])];
        $count = ['required', 'integer', 'min:0', 'max:9999'];
        $data = $this->input($request, [
            'code' => ['required', 'string', 'max:30'],
            'name' => ['required', 'string', 'max:150'],
            'status' => ['required', Rule::enum(TrainingCourseStatus::class)],
            'program' => ['required', 'string', Rule::in($allowed)],
            'starts_on' => ['required', 'date_format:Y-m-d'],
            'ends_on' => ['required', 'date_format:Y-m-d', 'after:starts_on'],
            'class_theory_students' => $count,
            'remote_theory_students' => $count,
            'report_no' => ['nullable', 'required_with:reported_on', 'string', 'max:50'],
            'reported_on' => ['nullable', 'required_with:report_no', 'date_format:Y-m-d'],
            'decision_no' => ['nullable', 'required_with:decided_on', 'string', 'max:50'],
            'note' => ['nullable', 'string', 'max:1000'],
            'is_open' => ['required', 'boolean'],
            ...array_fill_keys(array_keys(TrainingCourse::OPTIONAL_DATES), ['nullable', 'date_format:Y-m-d']),
            ...array_fill_keys(array_keys(TrainingCourse::PLAN_COUNTS), ['nullable', 'integer', 'min:0', 'max:9999']),
            'decided_on' => ['nullable', 'required_with:decision_no', 'date_format:Y-m-d'],
        ], TrainingCourse::OPTIONAL_DATES + TrainingCourse::PLAN_COUNTS + [
            'code' => 'mã khóa', 'program' => 'hạng đào tạo', 'starts_on' => 'ngày khai giảng', 'ends_on' => 'ngày bế giảng',
            'class_theory_students' => 'số học viên học tập trung', 'remote_theory_students' => 'số học viên tự học',
            'report_no' => 'số báo cáo', 'reported_on' => 'ngày báo cáo', 'is_open' => 'nhận học viên',
            'name' => 'tên khóa', 'status' => 'trạng thái', 'decision_no' => 'số quyết định khai giảng', 'note' => 'ghi chú',
        ]);
        $program = TrainingProgram::from($data['program']);
        $set = app(TrainingRules::class)->on(Carbon::parse($data['starts_on']));
        $maxDays = $set->maxDays($program);
        $data = ['code' => TrainingCourse::normalizeCode($data['code']), 'license_class_code' => $program->licenseClass()] + $data;
        $days = (int) Carbon::parse($data['starts_on'])->diffInDays(Carbon::parse($data['ends_on'])) + 1;
        $errors = array_filter([
            // Khóa khai trước khi có quy tắc vẫn giữ được mã cũ.
            'code' => $data['code'] === $course?->code ? null : $this->codeIssue($data['code'], $data['starts_on'], $school),
            'ends_on' => $days > $maxDays ? "Khóa {$program->label()} không quá {$maxDays} ngày, đang là {$days} ngày." : null,
            'program' => $set->covers($program) ? null : "{$set->document_no} chưa có định mức cho {$program->label()}.",
            'class_theory_students' => $data['class_theory_students'] + $data['remote_theory_students'] < 1 ? 'Khóa cần ít nhất 1 học viên.' : null,
            'theory_test_on' => $this->outsideCourse($data, 'theory_test_on'),
            'practice_test_on' => $this->outsideCourse($data, 'practice_test_on'),
            'exam_expected_on' => filled($data['exam_expected_on'] ?? null) && $data['exam_expected_on'] < $data['ends_on'] ? 'Ngày sát hạch phải từ ngày bế giảng trở đi.' : null,
            'teachers_in_use' => $this->fewerThanCourse($data, 'teachers_in_use', 'course_teachers'),
            'vehicles_in_use' => $this->fewerThanCourse($data, 'vehicles_in_use', 'course_vehicles'),
        ]);
        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
        if (! TrainingCourseStatus::from($data['status'])->acceptsStudents()) {
            $data['is_open'] = false;
        }

        return $data;
    }

    /** @param  array<string, mixed>  $data */
    private function outsideCourse(array $data, string $field): ?string
    {
        $date = $data[$field] ?? null;

        return filled($date) && ($date < $data['starts_on'] || $date > $data['ends_on']) ? 'Ngày kiểm tra phải nằm trong thời gian khóa.' : null;
    }

    /** @param  array<string, mixed>  $data */
    private function fewerThanCourse(array $data, string $inUse, string $course): ?string
    {
        return isset($data[$inUse], $data[$course]) && $data[$inUse] < $data[$course] ? 'Số đang sử dụng không được ít hơn số của khóa này.' : null;
    }

    private function codeIssue(string $code, string $startsOn, ExamSchool $school): ?string
    {
        $registry = trim((string) $school->registry_code);
        $year = substr($startsOn, 2, 2);

        return match (true) {
            preg_match(TrainingCourse::CODE_PATTERN, $code, $match) !== 1 => "Mã khóa gồm 5 số mã cơ sở, chữ K, 2 số cuối của năm và 4 số thứ tự, ví dụ 01003K{$year}0001.",
            $match[1] !== $year => "Hai số sau chữ K phải là năm khai giảng ({$year}).",
            preg_match('/^\d{5}$/', $registry) === 1 && ! str_starts_with($code, $registry) => "Mã khóa phải bắt đầu bằng mã cơ sở của trường ({$registry}).",
            default => null,
        };
    }

    private function uniqueCode(Closure $save): TrainingCourse
    {
        try {
            return $save();
        } catch (UniqueConstraintViolationException) {
            throw new ApiException(409, 'course_code_taken', 'Trường đã có khóa dùng mã này.', ['code' => ['Trường đã có khóa dùng mã này.']]);
        }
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
