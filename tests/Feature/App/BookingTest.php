<?php

namespace Tests\Feature\App;

use App\Enums\BookingStatus;
use App\Models\SessionReview;
use App\Models\Teacher;
use App\Models\TrainingSession;

class BookingTest extends AppTestCase
{
    public function test_student_sees_only_open_sessions_of_own_school(): void
    {
        $mine = $this->makeSession();
        $this->makeSession(['starts_at' => now()->subHour(), 'ends_at' => now()->addHour()]);
        $this->makeSession(['cancelled_at' => now()]);
        TrainingSession::factory()->create();

        $this->asStudent()->getJson('/v1/app/student/sessions?days=7')->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $mine->id)->assertJsonPath('data.0.seats_left', 1)->assertJsonPath('data.0.teacher.name', $this->teacher->name);
    }

    public function test_unenrolled_student_is_told_why_there_is_no_session(): void
    {
        $this->student->enrollment->update(['status' => 'paused']);
        $session = $this->makeSession();
        $this->assertNotNull($this->asStudent()->getJson('/v1/app/student/sessions')->assertOk()->assertJsonCount(0, 'data')->json('meta.blocked_reason'));
        $this->postJson('/v1/app/student/bookings', ['session_id' => $session->id])->assertConflict()->assertJsonPath('error.code', 'not_enrolled');
    }

    public function test_full_flow_from_booking_to_review(): void
    {
        $session = $this->makeSession();
        $id = $this->asStudent()->postJson('/v1/app/student/bookings', ['session_id' => $session->id])->assertCreated()->assertJsonPath('data.status', 'pending')->json('data.id');
        $this->assertSame(1, $this->teacherAccount->notifications()->count());

        $this->asTeacher()->getJson('/v1/app/teacher/sessions')->assertOk()->assertJsonPath('data.0.bookings.0.student.name', $this->student->name);
        $this->postJson("/v1/app/teacher/bookings/{$id}/results", ['present' => true, 'hours' => 2, 'km' => 12.5])->assertConflict()->assertJsonPath('error.code', 'booking_not_recordable');
        $this->postJson("/v1/app/teacher/bookings/{$id}/confirm")->assertOk()->assertJsonPath('data.status', 'confirmed');
        $this->getJson('/v1/app/teacher/sessions')->assertOk()->assertJsonPath('data.0.bookings.0.can_record', false);
        $this->postJson("/v1/app/teacher/bookings/{$id}/confirm")->assertConflict()->assertJsonPath('error.code', 'booking_not_pending');
        $this->postJson("/v1/app/teacher/bookings/{$id}/results", ['present' => true, 'hours' => 2, 'km' => 12.5])->assertConflict()->assertJsonPath('error.code', 'session_not_started');

        $this->travelTo($session->starts_at->copy()->addHour());
        $this->postJson("/v1/app/teacher/bookings/{$id}/results", ['present' => true])->assertUnprocessable()->assertJsonPath('error.details.hours.0', 'Cần nhập giờ học.');
        $this->postJson("/v1/app/teacher/bookings/{$id}/results", ['present' => true, 'hours' => 2, 'km' => 12.5, 'comment' => 'Tốt'])->assertOk()->assertJsonPath('data.status', 'completed')->assertJsonPath('data.result.km', 12.5);
        $this->assertNotNull($session->fresh()->finished_at);

        $this->postJson("/v1/app/teacher/bookings/{$id}/results", ['present' => true, 'hours' => 2, 'km' => 20])->assertUnprocessable()->assertJsonPath('error.details.edit_reason.0', 'Cần nhập lý do sửa.');
        $this->postJson("/v1/app/teacher/bookings/{$id}/results", ['present' => true, 'hours' => 2, 'km' => 20, 'edit_reason' => 'Gõ nhầm'])->assertOk()->assertJsonCount(2, 'data.history')->assertJsonPath('data.result.km', 20);

        $this->asStudent()->getJson('/v1/app/student/progress')->assertOk()->assertJsonPath('data.parts.2.key', 'yard_km')->assertJsonPath('data.parts.2.value', 20)
            ->assertJsonPath('data.parts.2.percent', 16)->assertJsonPath('data.parts.2.official', false)->assertJsonPath('data.parts.2.state_label', 'Chưa đủ');
        $this->postJson("/v1/app/student/bookings/{$id}/review", ['stars' => 5, 'criteria' => ['safety' => 4], 'comment' => 'Thầy nhiệt tình'])->assertCreated()->assertJsonPath('data.review.stars', 5);
        $this->postJson("/v1/app/student/bookings/{$id}/review", ['stars' => 1])->assertConflict()->assertJsonPath('error.code', 'review_not_allowed');

        $reviews = $this->asTeacher()->getJson('/v1/app/teacher/reviews')->assertOk()->assertJsonPath('data.average', 5)->assertJsonPath('data.reward.months.0.total', 20000);
        $this->assertStringNotContainsString($this->student->name, $reviews->getContent());
    }

    public function test_booking_rules(): void
    {
        $session = $this->makeSession();
        [, $other] = $this->makeStudent();
        $this->asStudent()->postJson('/v1/app/student/bookings', ['session_id' => $session->id])->assertCreated();
        $this->postJson('/v1/app/student/bookings', ['session_id' => $session->id])->assertConflict()->assertJsonPath('error.code', 'already_booked');
        $this->asStudent($other)->postJson('/v1/app/student/bookings', ['session_id' => $session->id])->assertConflict()->assertJsonPath('error.code', 'session_full');

        $colleague = Teacher::factory()->for($this->school, 'school')->create();
        $same = TrainingSession::factory()->for($colleague)->create();
        $this->asStudent()->postJson('/v1/app/student/bookings', ['session_id' => $same->id])->assertConflict()->assertJsonPath('error.code', 'time_conflict');
        $this->postJson('/v1/app/student/bookings', ['session_id' => TrainingSession::factory()->create()->id])->assertForbidden()->assertJsonPath('error.code', 'session_not_allowed');
        $this->postJson('/v1/app/student/bookings', ['session_id' => 999999])->assertNotFound()->assertJsonPath('error.code', 'session_not_found');

        $this->student->enrollment->update(['session_quota' => 1]);
        $later = $this->makeSession(['starts_at' => today()->addDays(3)->setTime(8, 0), 'ends_at' => today()->addDays(3)->setTime(10, 0)]);
        $this->asStudent()->postJson('/v1/app/student/bookings', ['session_id' => $later->id])->assertConflict()->assertJsonPath('error.code', 'quota_reached');
    }

    public function test_cancelling_follows_the_deadline_and_frees_the_seat(): void
    {
        $session = $this->makeSession();
        $booking = $session->bookings()->create(['student_id' => $this->student->id]);
        [, $other] = $this->makeStudent();

        $this->asStudent($other)->postJson("/v1/app/student/bookings/{$booking->id}/cancel")->assertNotFound();
        $this->asStudent()->postJson("/v1/app/student/bookings/{$booking->id}/cancel")->assertOk()->assertJsonPath('data.status', 'student_cancelled');
        $second = $this->asStudent($other)->postJson('/v1/app/student/bookings', ['session_id' => $session->id])->assertCreated()->json('data.id');

        $this->travelTo($session->starts_at->copy()->subHours(2));
        $this->postJson("/v1/app/student/bookings/{$second}/cancel")->assertConflict()->assertJsonPath('error.code', 'cancel_too_late');
    }

    public function test_teacher_creates_sessions_without_overlap_and_cancels_with_notice(): void
    {
        $date = today()->addDay()->toDateString();
        $body = ['type' => 'yard', 'content' => 'Bài 1', 'location' => 'Sân 1', 'date' => $date, 'start' => '08:00', 'end' => '10:00', 'capacity' => 2, 'cancel_hours' => 12];
        $id = $this->asTeacher()->postJson('/v1/app/teacher/sessions', $body)->assertCreated()->json('data.id');
        $this->postJson('/v1/app/teacher/sessions', ['start' => '09:00', 'end' => '11:00'] + $body)->assertConflict()->assertJsonPath('error.code', 'session_overlap');
        $this->postJson('/v1/app/teacher/sessions', ['start' => '10:00', 'end' => '11:00'] + $body)->assertCreated();
        $this->postJson('/v1/app/teacher/sessions', ['start' => '13:00', 'end' => '12:00'] + $body)->assertUnprocessable();
        $this->postJson('/v1/app/teacher/sessions', ['date' => today()->subDay()->toDateString()] + $body)->assertUnprocessable();

        $booking = TrainingSession::find($id)->bookings()->create(['student_id' => $this->student->id]);
        $this->postJson("/v1/app/teacher/sessions/{$id}/cancel", ['reason' => 'Xe hỏng'])->assertOk();
        $this->assertSame(BookingStatus::TeacherCancelled, $booking->fresh()->status);
        $this->assertStringContainsString('Xe hỏng', $this->studentAccount->notifications()->first()->body);
    }

    public function test_teacher_cannot_touch_another_teachers_data(): void
    {
        $foreign = TrainingSession::factory()->create();
        $booking = $foreign->bookings()->create(['student_id' => $this->student->id]);
        $this->asTeacher()->getJson("/v1/app/teacher/bookings/{$booking->id}")->assertNotFound();
        $this->postJson("/v1/app/teacher/bookings/{$booking->id}/confirm")->assertNotFound();
        $this->postJson("/v1/app/teacher/sessions/{$foreign->id}/cancel", ['reason' => 'x'])->assertNotFound();
    }

    public function test_absence_rejection_finish_and_review_report(): void
    {
        $absent = $this->pastBooking();
        $this->asTeacher()->postJson("/v1/app/teacher/bookings/{$absent->id}/results", ['present' => false])->assertOk()->assertJsonPath('data.status', 'absent')->assertJsonPath('data.result.km', null);
        $this->asStudent()->postJson("/v1/app/student/bookings/{$absent->id}/review", ['stars' => 1])->assertConflict();

        $running = $this->makeSession(['starts_at' => now()->subMinutes(30), 'ends_at' => now()->addHour()]);
        $this->asTeacher()->postJson("/v1/app/teacher/sessions/{$running->id}/finish")->assertOk()->assertJsonPath('data.state', 'finished');
        $this->postJson("/v1/app/teacher/sessions/{$running->id}/finish")->assertConflict();

        $pending = $this->makeSession()->bookings()->create(['student_id' => $this->student->id]);
        $this->postJson("/v1/app/teacher/bookings/{$pending->id}/reject", [])->assertUnprocessable();
        $this->postJson("/v1/app/teacher/bookings/{$pending->id}/reject", ['reason' => 'Bận'])->assertOk()->assertJsonPath('data.status', 'teacher_cancelled');

        $review = SessionReview::create(['session_booking_id' => $absent->id, 'teacher_id' => $this->teacher->id, 'stars' => 1]);
        $this->postJson("/v1/app/teacher/reviews/{$review->id}/report", ['reason' => 'Nhầm buổi'])->assertOk();
        $this->assertNotNull($review->fresh()->reported_at);
        $this->getJson('/v1/app/teacher/dashboard')->assertOk()->assertJsonStructure(['data' => ['teacher', 'stats' => ['month_sessions', 'active_students'], 'sessions']]);
        $this->getJson('/v1/app/teacher/students?q='.urlencode($this->student->name))->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $this->student->id);
    }

    public function test_reminders_are_sent_once(): void
    {
        $booking = $this->makeSession(['starts_at' => now()->addHours(20), 'ends_at' => now()->addHours(22)])->bookings()->create(['student_id' => $this->student->id, 'status' => 'confirmed']);
        $this->artisan('app:send-reminders')->assertSuccessful();
        $this->artisan('app:send-reminders')->assertSuccessful();
        $this->assertSame(1, $this->studentAccount->notifications()->count());
        $this->assertNotNull($booking->fresh()->reminded_at);
    }
}
