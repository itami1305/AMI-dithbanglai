<?php

namespace App\Services\App;

use App\Enums\BookingStatus;
use App\Enums\TeacherPosition;
use App\Enums\TeacherStatus;
use App\Enums\TrainingProgram;
use App\Enums\TrainingType;
use App\Models\Enrollment;
use App\Models\SessionBooking;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\TrainingCourse;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/** Học viên đang học của một trường: ai còn thiếu khóa, chương trình, lịch lý thuyết. */
class SchoolStudents
{
    /** Trong số ngày này từ khi ghi danh thì coi là học viên mới. */
    private const NEW_DAYS = 7;

    public function __construct(private TrainingVolume $volume, private StudentProgress $progress, private AppNotifier $notifier) {}

    /**
     * Học viên giáo viên này được xếp lịch: cùng trường; giáo viên dạy chỉ thấy đúng hạng mình dạy.
     *
     * @return Builder<Student>
     */
    public function query(Teacher $teacher): Builder
    {
        return Student::query()->whereHas('enrollment', fn (Builder $query) => $query
            ->where('exam_school_id', $teacher->exam_school_id)->where('status', 'studying')
            ->when(! $teacher->isManager(), fn (Builder $query) => $query->whereIn('license_class_code', $teacher->license_classes ?? [])));
    }

    /** @return Collection<int, Student> mới ghi danh trước */
    public function all(Teacher $teacher): Collection
    {
        return $this->query($teacher)->with(['enrollment.trainingCourse', 'bookings.session', 'bookings.latestResult'])->get()
            ->sortByDesc(fn (Student $student) => $student->enrollment->created_at)->values();
    }

    /** Buổi lý thuyết sắp tới đã có chỗ. */
    public function nextTheory(Student $student): ?CarbonInterface
    {
        return $student->bookings
            ->filter(fn (SessionBooking $booking): bool => in_array($booking->status, BookingStatus::ACTIVE, true)
                && $booking->session->type === TrainingType::Theory && $booking->session->cancelled_at === null && $booking->session->ends_at->isFuture())
            ->min(fn (SessionBooking $booking) => $booking->session->starts_at);
    }

    /** @return array{value: int|float, required: int|float}|null */
    public function theory(Student $student): ?array
    {
        $part = collect($this->volume->evaluate($student)['parts'])->firstWhere('key', 'theory_hours');

        return ($part['target'] ?? null) === null ? null : ['value' => $part['value'], 'required' => $part['required']];
    }

    /** @return list<string> phần ghi danh còn thiếu */
    public function missing(Enrollment $enrollment): array
    {
        return array_values(array_filter([
            $enrollment->training_course_id === null ? 'khóa' : null,
            $enrollment->program === null ? 'chương trình đào tạo' : null,
        ]));
    }

    /**
     * Dòng để chọn học viên khi xếp lịch. Cần lịch lý thuyết: còn thiếu giờ (hoặc chưa có định mức) và chưa có buổi nào sắp tới.
     *
     * @return array<string, mixed>
     */
    public function candidate(Student $student): array
    {
        $theory = $this->theory($student);
        $next = $this->nextTheory($student);

        return [
            'id' => $student->id,
            'name' => $student->name,
            'license_class' => $student->enrollment->license_class_code,
            'course_code' => $student->enrollment->course_code,
            'theory' => $theory,
            'next_theory_at' => $next?->toIso8601String(),
            'needs_theory' => $next === null && ($student->enrollment->program === null || ($theory !== null && $theory['value'] < $theory['required'])),
        ];
    }

    /**
     * Dòng trong danh sách của giáo viên điều hành, kèm các lựa chọn để bổ sung phần còn thiếu ngay tại chỗ.
     *
     * @param  Collection<int, TrainingCourse>  $courses  khóa đang nhận của trường
     * @return array<string, mixed>
     */
    public function row(Student $student, Collection $courses): array
    {
        $enrollment = $student->enrollment;

        return $this->candidate($student) + $this->progress->summary($student) + [
            'phone' => $student->phone,
            'enrolled_at' => $enrollment->created_at->toIso8601String(),
            'is_new' => $enrollment->created_at->greaterThan(now()->subDays(self::NEW_DAYS)),
            'missing' => $this->missing($enrollment),
            'course_id' => $enrollment->training_course_id,
            'program' => ($enrollment->program ?? $enrollment->trainingCourse?->program)?->value,
            'courses' => $courses->where('license_class_code', $enrollment->license_class_code)
                ->map(fn (TrainingCourse $course): array => ['id' => $course->id, 'code' => $course->code, 'name' => $course->name, 'program' => $course->program?->value])->values(),
            'programs' => array_map(fn (TrainingProgram $program): array => ['value' => $program->value, 'label' => $program->label()], TrainingProgram::forClasses([$enrollment->license_class_code])),
        ];
    }

    /** Báo giáo viên điều hành khi học viên được ghi danh hoặc chuyển vào trường. Gọi ngay sau khi lưu ghi danh. */
    public function announce(Enrollment $enrollment): void
    {
        if (! $enrollment->wasRecentlyCreated && ! $enrollment->wasChanged('exam_school_id')) {
            return;
        }
        $missing = $this->missing($enrollment);
        $next = $missing === [] ? 'Hãy xếp lịch học lý thuyết.' : 'Cần bổ sung '.implode(', ', $missing).', rồi xếp lịch lý thuyết.';
        $about = implode(', ', array_filter([$enrollment->student->name, "hạng {$enrollment->license_class_code}", $enrollment->course_code ? "khóa {$enrollment->course_code}" : null]));
        $managers = Teacher::query()->where('exam_school_id', $enrollment->exam_school_id)->where('position', TeacherPosition::Manager)
            ->where('status', TeacherStatus::Approved)->with('account')->get();

        foreach ($managers as $manager) {
            $this->notifier->send($manager, 'Học viên mới vào trường', "{$about}. {$next}", 'school/students');
        }
    }
}
