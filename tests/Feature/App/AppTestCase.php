<?php

namespace Tests\Feature\App;

use App\Enums\TrainingProgram;
use App\Models\AppAccount;
use App\Models\ExamSchool;
use App\Models\SessionBooking;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\TrainingSession;
use App\Services\App\TrainingRules;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/** Dựng sẵn một trường, một giáo viên đã duyệt và một học viên đang học của trường đó. */
abstract class AppTestCase extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected ExamSchool $school;

    protected Teacher $teacher;

    protected Student $student;

    protected AppAccount $teacherAccount;

    protected AppAccount $studentAccount;

    protected function setUp(): void
    {
        parent::setUp();
        $this->school = ExamSchool::factory()->create();
        $this->teacher = Teacher::factory()->for($this->school, 'school')->create();
        $this->teacherAccount = AppAccount::create(['role' => 'teacher', 'teacher_id' => $this->teacher->id, 'phone' => $this->teacher->phone, 'password' => 'mat-khau-gv']);
        [$this->student, $this->studentAccount] = $this->makeStudent();
    }

    /**
     * @param  array<string, mixed>  $enrollment
     * @return array{0: Student, 1: AppAccount}
     */
    protected function makeStudent(array $enrollment = []): array
    {
        $student = Student::factory()->create();
        $student->enrollment()->create($enrollment + ['exam_school_id' => $this->school->id, 'license_class_code' => 'B', 'course_code' => 'B-K24'] + app(TrainingRules::class)->snapshotFor(TrainingProgram::BManual, null, null));

        return [$student, AppAccount::create(['role' => 'student', 'student_id' => $student->id, 'phone' => $student->phone, 'password' => 'mat-khau-hv'])];
    }

    /** Đủ số chính thức ở mọi chỉ tiêu có định mức. */
    protected function completeVolume(Student $student): void
    {
        $student->enrollment->update(['official' => array_filter(array_column($student->enrollment->requirements, 'target', 'key')), 'official_checked_on' => today(), 'official_source' => 'Báo cáo trường']);
    }

    /** Đã lập học phí và đóng đủ. */
    protected function setPaidTuition(Student $student): void
    {
        $student->charges()->create(['name' => 'Trọn gói', 'amount' => 5_000_000]);
        $student->payments()->create(['amount' => 5_000_000, 'paid_at' => today(), 'method' => 'cash']);
    }

    protected function asStudent(?AppAccount $account = null): static
    {
        Sanctum::actingAs(($account ?? $this->studentAccount)->fresh());

        return $this;
    }

    protected function asTeacher(): static
    {
        Sanctum::actingAs($this->teacherAccount->fresh());

        return $this;
    }

    /** @param array<string, mixed> $attributes */
    protected function makeSession(array $attributes = []): TrainingSession
    {
        return TrainingSession::factory()->for($this->teacher)->create($attributes);
    }

    /** Buổi đã qua giờ bắt đầu, lượt đặt đã xác nhận. */
    protected function pastBooking(): SessionBooking
    {
        $start = now()->subHours(3);

        return $this->makeSession(['starts_at' => $start, 'ends_at' => $start->copy()->addHours(2)])
            ->bookings()->create(['student_id' => $this->student->id, 'status' => 'confirmed']);
    }
}
