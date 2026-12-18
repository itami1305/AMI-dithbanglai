<?php

namespace App\Services\App;

use App\Enums\TeacherStatus;
use App\Enums\TrainingCourseStatus;
use App\Enums\TrainingProgram;
use App\Exceptions\ApiException;
use App\Models\Enrollment;
use App\Models\ExamSchool;
use App\Models\LicenseClass;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\TrainingCourse;
use App\Support\ValidationMessages;
use App\Support\VietnamAddress;
use Carbon\CarbonInterface;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Việc giáo viên điều hành làm trong trường của mình, dùng chung cho app (API) và trang quản trị web.
 * Nơi gọi phải kiểm tra vai trò điều hành trước; ở đây mọi truy vấn giới hạn trong trường của $manager.
 */
class SchoolManagement
{
    /** Giấy phép, tên, loại và trạng thái trường không nằm ở đây: chỉ admin đối chiếu và sửa. */
    public const EDITABLE = ['phone', 'email', 'website', 'representative', 'yard_area', 'practice_vehicle_count', 'simulator_count', 'theory_teacher_count', 'practice_teacher_count', 'has_dat'];

    public function __construct(
        private TrainingRules $rules,
        private EnrollmentCourses $enrollmentCourses,
        private SchoolStudents $students,
        private TeacherApproval $approval,
    ) {}

    /** @param  array<string, mixed>  $input */
    public function updateSchool(Teacher $manager, array $input): void
    {
        $count = ['nullable', 'integer', 'min:0', 'max:65535'];
        $data = $this->validate($input, [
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
        $manager->school->update(array_intersect_key($data, array_flip(self::EDITABLE)) + VietnamAddress::attributes($data));
    }

    /** @param  array<string, mixed>  $input */
    public function createCourse(Teacher $manager, array $input): TrainingCourse
    {
        $school = $manager->school;
        if (! $school->type->trains()) {
            throw new ApiException(409, 'school_not_training', 'Trường này chỉ đăng ký sát hạch nên không mở khóa đào tạo được.');
        }
        $data = $this->courseInput($input, $school);

        return $this->uniqueCode(fn () => DB::transaction(function () use ($manager, $school, $data): TrainingCourse {
            // Khóa dòng trường để hai người tạo cùng lúc không nhận trùng số thứ tự.
            $school = ExamSchool::query()->lockForUpdate()->findOrFail($school->id);
            $repeated = $school->trainingCourses()->where('name', $data['name'])->where('program', $data['program'])
                ->whereDate('starts_on', $data['starts_on'])->where('created_at', '>', now()->subMinute())->first();
            if ($repeated !== null) {
                throw new ApiException(409, 'course_repeated', "Khóa này vừa được tạo với mã {$repeated->code}.");
            }

            return $school->trainingCourses()->create(['code' => $this->nextCourseCode($school, Carbon::parse($data['starts_on'])), 'created_by_teacher_id' => $manager->id] + $data);
        }));
    }

    /** @param  array<string, mixed>  $input */
    public function updateCourse(Teacher $manager, int $id, array $input): TrainingCourse
    {
        $school = $manager->school;

        return $this->uniqueCode(fn () => DB::transaction(function () use ($school, $id, $input): TrainingCourse {
            $course = $school->trainingCourses()->lockForUpdate()->findOrFail($id);
            $data = $this->courseInput($input, $school, $course);
            $enrollments = $course->enrollments()->get();

            $changed = $data['license_class_code'] !== $course->license_class_code || ($course->program !== null && $data['program'] !== $course->program->value);
            if ($enrollments->isNotEmpty() && $changed) {
                throw new ApiException(409, 'course_in_use', 'Khóa đã có học viên nên không đổi được hạng.');
            }
            $course->update($data);
            // Mã khóa được chép vào ghi danh để hiển thị, đổi mã thì cập nhật theo.
            $enrollments->each(fn (Enrollment $enrollment) => $enrollment->update(['course_code' => $course->code]));
            $this->enrollmentCourses->fillProgram($course);

            return $course;
        }));
    }

    /**
     * Bổ sung khóa, chương trình còn thiếu; đã đủ rồi thì AMI đổi.
     *
     * @param  array<string, mixed>  $input
     */
    public function setupStudent(Teacher $manager, int $id, array $input): Student
    {
        $data = $this->validate($input, ['training_course_id' => ['nullable', 'integer'], 'program' => ['nullable', Rule::enum(TrainingProgram::class)]], ['training_course_id' => 'khóa', 'program' => 'chương trình đào tạo']);
        $student = $this->students->query($manager)->findOrFail($id);
        DB::transaction(function () use ($student, $data): void {
            $enrollment = $student->enrollment()->lockForUpdate()->firstOrFail();
            if ($this->students->missing($enrollment) === []) {
                throw new ApiException(409, 'enrollment_complete', 'Học viên đã có khóa và chương trình. Cần đổi thì liên hệ AMI.');
            }
            $enrollment->update($this->enrollmentCourses->resolve([
                'training_course_id' => $enrollment->training_course_id ?? $data['training_course_id'] ?? null,
                'program' => $enrollment->program?->value ?? $data['program'] ?? null,
            ] + $enrollment->only(['exam_school_id', 'license_class_code']), $enrollment));
        });

        return $student->refresh();
    }

    /**
     * Giáo viên khác của trường, người chờ duyệt trước.
     *
     * @return Builder<Teacher>
     */
    public function teachers(Teacher $manager): Builder
    {
        return Teacher::query()->where('exam_school_id', $manager->exam_school_id)->whereKeyNot($manager->id)
            ->orderByRaw("case when status = 'pending' then 0 else 1 end")->orderBy('name');
    }

    /** @param  array<string, mixed>  $input */
    public function reviewTeacher(Teacher $manager, int $id, array $input): Teacher
    {
        $data = $this->validate($input, [
            'status' => ['required', Rule::in([TeacherStatus::Approved->value, TeacherStatus::Rejected->value])],
            'reason' => ['nullable', 'required_if:status,rejected', 'string', 'max:255'],
        ], ['status' => 'kết quả', 'reason' => 'lý do']);

        return DB::transaction(function () use ($manager, $id, $data): Teacher {
            $teacher = Teacher::query()->where('exam_school_id', $manager->exam_school_id)->lockForUpdate()->findOrFail($id);
            $this->approval->decide($teacher, $manager, TeacherStatus::from($data['status']), $data['reason'] ?? null);

            return $teacher;
        });
    }

    /** @return Collection<int, TrainingCourse> */
    public function openCourses(Teacher $teacher): Collection
    {
        return $teacher->school->trainingCourses()->where('is_open', true)->orderBy('starts_on')->get();
    }

    /**
     * Hạng được mở khóa: theo giấy phép admin đã khai, chưa khai thì mọi hạng.
     *
     * @return list<string>
     */
    public function classes(ExamSchool $school): array
    {
        $codes = $school->licenseClasses()->pluck('code');

        return ($codes->isEmpty() ? LicenseClass::query()->orderBy('sort_order')->pluck('code') : $codes)->values()->all();
    }

    /**
     * Chương trình được mở khóa, theo các hạng của trường.
     *
     * @return list<array<string, mixed>>
     */
    public function programs(ExamSchool $school): array
    {
        $set = $this->rules->current();

        return array_map(fn (TrainingProgram $program): array => [
            'value' => $program->value,
            'label' => $program->label(),
            'license_class' => $program->licenseClass(),
            'is_upgrade' => $program->isUpgrade(),
            'is_motorcycle' => $program->isMotorcycle(),
            'max_days' => $this->rules->widestMaxDays($program),
            ...$set->minimum($program),
        ], TrainingProgram::forClasses($this->classes($school)));
    }

    /** Năm số đầu của mã khóa: mã cơ sở của trường; chưa khai thì tạm dùng số thứ tự trường trong hệ thống. */
    public function coursePrefix(ExamSchool $school): string
    {
        return $this->registryCode($school) ?? sprintf('%05d', $school->id);
    }

    /** Mã cơ sở đúng dạng 5 số, chưa có thì null. */
    public function registryCode(ExamSchool $school): ?string
    {
        $registry = trim((string) $school->registry_code);

        return preg_match('/^\d{5}$/', $registry) === 1 ? $registry : null;
    }

    /** Mã khóa kế tiếp của trường trong năm khai giảng. */
    private function nextCourseCode(ExamSchool $school, CarbonInterface $startsOn): string
    {
        $prefix = $this->coursePrefix($school).'K'.$startsOn->format('y');
        $last = $school->trainingCourses()->where('code', 'like', "{$prefix}%")->pluck('code')
            ->filter(fn (string $code): bool => preg_match(TrainingCourse::CODE_PATTERN, $code) === 1)
            ->max(fn (string $code): int => (int) substr($code, -4)) ?? 0;
        if ($last >= 9999) {
            throw new ApiException(409, 'course_code_exhausted', "Trường đã dùng hết số thứ tự khóa của năm {$startsOn->format('Y')}.");
        }

        return $prefix.str_pad((string) ($last + 1), 4, '0', STR_PAD_LEFT);
    }

    /**
     * Khóa mới không nhận mã từ người dùng, máy chủ tự cấp khi lưu.
     * Thông tin khóa theo Báo cáo đăng ký khóa (Mẫu số 01), Kế hoạch đào tạo (Mẫu số 03) của Thông tư 14/2025/TT-BXD và lịch hiện cho học viên.
     *
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    private function courseInput(array $input, ExamSchool $school, ?TrainingCourse $course = null): array
    {
        $allowed = [...array_column($this->programs($school), 'value'), ...array_filter([$course?->program?->value])];
        $count = ['required', 'integer', 'min:0', 'max:9999'];
        $data = $this->validate($input, [
            ...($course === null ? [] : ['code' => ['required', 'string', 'max:30']]),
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
        $set = $this->rules->on(Carbon::parse($data['starts_on']));
        $maxDays = $set->maxDays($program);
        $data = ['license_class_code' => $program->licenseClass()] + ($course === null ? [] : ['code' => TrainingCourse::normalizeCode($data['code'])]) + $data;
        $days = (int) Carbon::parse($data['starts_on'])->diffInDays(Carbon::parse($data['ends_on'])) + 1;
        $errors = array_filter([
            // Khóa khai trước khi có quy tắc vẫn giữ được mã cũ.
            'code' => $course === null || $data['code'] === $course->code ? null : $this->codeIssue($data['code'], $data['starts_on'], $school),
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
        $registry = $this->registryCode($school);
        $year = substr($startsOn, 2, 2);

        return match (true) {
            preg_match(TrainingCourse::CODE_PATTERN, $code, $match) !== 1 => "Mã khóa gồm 5 số mã cơ sở, chữ K, 2 số cuối của năm và 4 số thứ tự, ví dụ 01003K{$year}0001.",
            $match[1] !== $year => "Hai số sau chữ K phải là năm khai giảng ({$year}).",
            $registry !== null && ! str_starts_with($code, $registry) => "Mã khóa phải bắt đầu bằng mã cơ sở của trường ({$registry}).",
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

    /**
     * @param  array<string, mixed>  $input
     * @param  array<string, mixed>  $rules
     * @param  array<string, string>  $attributes
     * @return array<string, mixed>
     */
    private function validate(array $input, array $rules, array $attributes): array
    {
        return Validator::make($input, $rules, ValidationMessages::ALL, $attributes)->validate();
    }
}
