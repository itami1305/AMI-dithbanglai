<?php

namespace App\Services\App;

use App\Enums\TrainingProgram;
use App\Models\Enrollment;
use App\Models\ExamSchool;
use App\Models\TrainingCourse;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;

/** Trường và khóa mà admin được chọn khi ghi danh. Khóa do giáo viên điều hành của trường khai. */
class EnrollmentCourses
{
    public function __construct(private TrainingRules $rules) {}

    /** @return array{schools: Collection<int, ExamSchool>, courses: Collection<int, TrainingCourse>} */
    public function options(?Enrollment $current = null): array
    {
        $schools = ExamSchool::query()
            ->where(fn (Builder $query) => $query->acceptsStudents())
            ->when($current, fn (Builder $query) => $query->orWhere('id', $current->exam_school_id))
            ->orderBy('name')->get(['id', 'name']);

        return [
            'schools' => $schools,
            'courses' => TrainingCourse::query()->with('school:id,name')->whereIn('exam_school_id', $schools->modelKeys())
                ->where(fn (Builder $query) => $query->where('is_open', true)->when($current?->training_course_id, fn (Builder $query, int $id) => $query->orWhere('id', $id)))
                ->orderBy('starts_on')->orderBy('code')->get(),
        ];
    }

    /**
     * Kiểm tra trường, hạng, khóa, chương trình khớp nhau; điền mã khóa và chụp định mức theo ngày khai giảng.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function resolve(array $data, ?Enrollment $current = null): array
    {
        $schoolId = (int) $data['exam_school_id'];
        $sameSchool = $current?->exam_school_id === $schoolId;

        if (! $sameSchool && ! ExamSchool::query()->acceptsStudents()->whereKey($schoolId)->exists()) {
            throw ValidationException::withMessages(['exam_school_id' => 'Trường này không đào tạo hoặc chưa hoạt động, không ghi danh được.']);
        }
        if (blank($data['training_course_id'] ?? null)) {
            // Mã nhập tay từ trước khi có danh mục khóa được giữ lại, trừ khi đổi trường hoặc hạng.
            $keep = $sameSchool && $current->license_class_code === $data['license_class_code'] && $current->training_course_id === null;

            return $this->rules->snapshotFor($this->program($data), null, $current) + ['training_course_id' => null, 'course_code' => $keep ? $current->course_code : null] + Arr::except($data, 'program');
        }

        $course = TrainingCourse::query()->find((int) $data['training_course_id']);
        if (! $course || $course->exam_school_id !== $schoolId || $course->license_class_code !== $data['license_class_code']) {
            throw ValidationException::withMessages(['training_course_id' => 'Khóa không thuộc trường và hạng đã chọn.']);
        }
        if (! $course->is_open && $current?->training_course_id !== $course->id) {
            throw ValidationException::withMessages(['training_course_id' => "Khóa {$course->code} đã đóng nhận học viên."]);
        }

        return $this->rules->snapshotFor($course->program ?? $this->program($data), $course, $current) + ['training_course_id' => $course->id, 'course_code' => $course->code] + Arr::except($data, 'program');
    }

    /** Khóa vừa được chọn hạng đào tạo: chốt định mức cho học viên của khóa còn thiếu. */
    public function fillProgram(TrainingCourse $course): void
    {
        if ($course->program === null) {
            return;
        }
        $course->enrollments()->whereNull('program')->get()
            ->each(fn (Enrollment $enrollment) => $enrollment->update($this->rules->snapshotFor($course->program, $course, $enrollment)));
    }

    /** @param array<string, mixed> $data */
    private function program(array $data): ?TrainingProgram
    {
        $program = TrainingProgram::tryFrom((string) ($data['program'] ?? ''));
        if ($program !== null && $program->licenseClass() !== $data['license_class_code']) {
            throw ValidationException::withMessages(['program' => 'Chương trình đào tạo không thuộc hạng đã chọn.']);
        }

        // Hạng chỉ có một chương trình thì tự chốt; hạng B (tự động, cơ khí) và nâng hạng phải chọn.
        $only = TrainingProgram::forClasses([$data['license_class_code']]);

        return $program ?? (count($only) === 1 ? $only[0] : null);
    }
}
