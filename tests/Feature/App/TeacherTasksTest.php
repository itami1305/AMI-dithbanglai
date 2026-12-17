<?php

namespace Tests\Feature\App;

use App\Enums\TeacherPosition;
use App\Models\AdminUser;
use App\Models\ExamSchool;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\TrainingCourse;
use App\Models\TrainingSession;

class TeacherTasksTest extends AppTestCase
{
    private const CLASS_BODY = ['type' => 'theory', 'content' => 'Luật giao thông', 'location' => 'Phòng 1', 'start' => '08:00', 'end' => '11:00', 'capacity' => 40, 'cancel_hours' => 12];

    private function asManager(): static
    {
        $this->teacher->update(['position' => TeacherPosition::Manager]);

        return $this->asTeacher();
    }

    private function asAdmin(): static
    {
        return $this->actingAs(AdminUser::create(['name' => 'Quản trị', 'email' => 'admin@example.test', 'password' => 'long-secret-password', 'is_active' => true]), 'admin');
    }

    /** @return list<string> */
    private function taskKeys(): array
    {
        return array_column($this->getJson('/v1/app/teacher/dashboard')->assertOk()->json('data.tasks'), 'key');
    }

    private function course(?string $program = 'B-MT'): TrainingCourse
    {
        return TrainingCourse::factory()->for($this->school, 'school')->create(['license_class_code' => 'B', 'program' => $program, 'starts_on' => '2026-12-20', 'is_open' => true]);
    }

    public function test_theory_class_is_scheduled_for_students_and_the_task_disappears(): void
    {
        [$second] = $this->makeStudent();
        $this->asTeacher();
        $this->assertSame(['theory', 'sessions'], $this->taskKeys());
        $rows = $this->getJson('/v1/app/teacher/session-students')->assertOk()->json('data');
        $this->assertSame([true, true], array_column($rows, 'needs_theory'));
        $this->assertArrayNotHasKey('phone', $rows[0]);

        $ids = [$this->student->id, $second->id];
        $id = $this->postJson('/v1/app/teacher/sessions', self::CLASS_BODY + ['date' => today()->addDays(2)->toDateString(), 'student_ids' => $ids])
            ->assertCreated()->assertJsonPath('data.has_distance', false)->assertJsonCount(2, 'data.bookings')->assertJsonPath('data.bookings.0.status', 'confirmed')->json('data.id');
        $this->assertSame([], $this->taskKeys());
        $this->assertDatabaseHas('app_notifications', ['app_account_id' => $this->studentAccount->id, 'title' => 'Bạn có lịch học mới']);

        // Xếp lại không tạo trùng.
        $this->postJson("/v1/app/teacher/sessions/{$id}/students", ['student_ids' => $ids])->assertOk()->assertJsonCount(2, 'data.bookings');

        $this->travelTo(today()->addDays(2)->setTime(12, 0));
        $this->assertContains('results', $this->taskKeys());
        $absent = TrainingSession::findOrFail($id)->bookings()->where('student_id', $second->id)->value('id');
        $this->postJson("/v1/app/teacher/sessions/{$id}/attendance", ['hours' => 3, 'absent' => [$absent]])->assertOk()->assertJsonPath('message', 'Đã điểm danh 2 học viên.');
        $this->postJson("/v1/app/teacher/sessions/{$id}/attendance", ['hours' => 3, 'absent' => []])->assertStatus(409);
        $this->assertNotContains('results', $this->taskKeys());
        $this->assertContains('theory', $this->taskKeys());

        $this->asStudent()->getJson('/v1/app/student/progress')->assertOk()->assertJsonPath('data.parts.0.key', 'theory_hours')->assertJsonPath('data.parts.0.value', 3);
    }

    public function test_group_assignment_stops_with_names_and_keeps_other_schools_out(): void
    {
        $session = $this->makeSession();
        $session->bookings()->create(['student_id' => $this->student->id, 'status' => 'confirmed']);
        $other = $this->makeSession(['type' => 'theory', 'capacity' => 1]);
        [$second] = $this->makeStudent();
        $this->asTeacher()->postJson("/v1/app/teacher/sessions/{$other->id}/students", ['student_ids' => [$this->student->id, $second->id]])
            ->assertStatus(422)->assertJsonPath('error.details.student_ids.0', "{$this->student->name} đã có buổi khác trùng giờ. Bỏ chọn rồi lưu lại.");
        $this->assertSame(0, $other->bookings()->count());

        [$outsider] = $this->makeStudent(['exam_school_id' => ExamSchool::factory()->create()->id]);
        [$wrongClass] = $this->makeStudent(['license_class_code' => 'C1']);
        foreach ([$outsider, $wrongClass] as $student) {
            $this->postJson("/v1/app/teacher/sessions/{$other->id}/students", ['student_ids' => [$student->id]])->assertStatus(422);
        }
        $foreign = TrainingSession::factory()->for(Teacher::factory()->for($this->school, 'school'))->create();
        $this->getJson("/v1/app/teacher/sessions/{$foreign->id}")->assertNotFound();
        $this->postJson("/v1/app/teacher/sessions/{$foreign->id}/students", ['student_ids' => [$second->id]])->assertNotFound();
    }

    public function test_theory_does_not_use_the_practice_quota(): void
    {
        $this->student->enrollment->update(['session_quota' => 1]);
        $this->makeSession()->bookings()->create(['student_id' => $this->student->id, 'status' => 'completed']);
        $later = ['starts_at' => today()->addDays(4)->setTime(8, 0), 'ends_at' => today()->addDays(4)->setTime(10, 0)];
        $theory = $this->makeSession(['type' => 'theory'] + $later);
        $yard = $this->makeSession(['starts_at' => today()->addDays(5)->setTime(8, 0), 'ends_at' => today()->addDays(5)->setTime(10, 0)]);
        $this->asStudent()->postJson('/v1/app/student/bookings', ['session_id' => $theory->id])->assertCreated();
        $this->postJson('/v1/app/student/bookings', ['session_id' => $yard->id])->assertStatus(409)->assertJsonPath('error.code', 'quota_reached');
    }

    public function test_driving_sessions_still_need_km_for_each_student(): void
    {
        $booking = $this->pastBooking();
        $this->asTeacher()->postJson("/v1/app/teacher/bookings/{$booking->id}/results", ['present' => true, 'hours' => 2])->assertStatus(422)->assertJsonPath('error.details.km.0', 'Cần nhập số km.');
        $this->postJson("/v1/app/teacher/sessions/{$booking->training_session_id}/attendance", ['hours' => 2, 'absent' => []])->assertStatus(409)->assertJsonPath('error.code', 'attendance_not_allowed');
    }

    public function test_manager_is_told_about_a_new_student_and_completes_the_enrollment(): void
    {
        $this->asManager();
        $this->student->enrollment->update(['status' => 'stopped']);
        $course = $this->course();
        $student = Student::factory()->create();
        $body = ['exam_school_id' => $this->school->id, 'license_class_code' => 'B', 'training_course_id' => null, 'program' => null, 'status' => 'studying'];
        $this->asAdmin()->put("/admin/students/{$student->id}/app/enrollment", $body)->assertSessionHasNoErrors();
        $this->put("/admin/students/{$student->id}/app/enrollment", $body)->assertSessionHasNoErrors();
        $this->assertSame(1, $this->teacherAccount->notifications()->where('title', 'Học viên mới vào trường')->where('link', 'school/students')->count());

        $this->asTeacher();
        $this->assertSame(['student_setup', 'theory', 'sessions'], $this->taskKeys());
        $this->getJson('/v1/app/teacher/school/students')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.missing', ['khóa', 'chương trình đào tạo'])
            ->assertJsonPath('data.0.courses.0.id', $course->id)->assertJsonPath('data.0.is_new', true);
        $this->putJson("/v1/app/teacher/school/students/{$student->id}", ['training_course_id' => $course->id])->assertOk()->assertJsonPath('data.missing', [])->assertJsonPath('data.theory.required', 106.4);
        $this->assertSame(['theory', 'sessions'], $this->taskKeys());
        $this->putJson("/v1/app/teacher/school/students/{$student->id}", ['training_course_id' => $course->id])->assertStatus(409)->assertJsonPath('error.code', 'enrollment_complete');

        [$outsider] = $this->makeStudent(['exam_school_id' => ExamSchool::factory()->create()->id]);
        $this->putJson("/v1/app/teacher/school/students/{$outsider->id}", ['program' => 'B-MT'])->assertNotFound();
        $this->teacher->update(['position' => TeacherPosition::Instructor]);
        $this->asTeacher()->getJson('/v1/app/teacher/school/students')->assertForbidden();
    }

    public function test_choosing_the_course_program_fills_its_students(): void
    {
        $course = $this->course(null);
        $this->student->enrollment->update(['training_course_id' => $course->id, 'program' => null, 'training_rule_set_id' => null, 'requirements' => null]);
        $this->asManager();
        $this->assertSame(['course_program', 'theory', 'sessions'], $this->taskKeys());
        $this->putJson("/v1/app/teacher/school/courses/{$course->id}", [
            'code' => $course->code, 'name' => 'Khóa B', 'status' => 'upcoming', 'program' => 'B-AT', 'starts_on' => '2026-12-20', 'ends_on' => '2027-03-01',
            'class_theory_students' => 20, 'remote_theory_students' => 0, 'is_open' => true,
        ])->assertOk();
        $this->assertSame('B-AT', $this->student->enrollment->fresh()->program->value);
        $this->assertSame(['theory', 'sessions'], $this->taskKeys());
    }

    public function test_single_program_classes_are_settled_without_choosing(): void
    {
        $this->asAdmin()->put("/admin/students/{$this->student->id}/app/enrollment", ['exam_school_id' => $this->school->id, 'license_class_code' => 'B1', 'status' => 'studying'])->assertSessionHasNoErrors();
        $this->assertSame('B1', $this->student->enrollment()->first()->program->value);
    }
}
