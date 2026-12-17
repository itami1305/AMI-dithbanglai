<?php

namespace Tests\Feature\App;

use App\Enums\BookingStatus;
use App\Enums\TeacherPosition;
use App\Enums\TeacherStatus;
use App\Models\MockExam;
use App\Models\Question;
use App\Models\QuestionProgress;
use App\Models\TrainingSession;
use Illuminate\Testing\TestResponse;

class AccountDeletionTest extends AppTestCase
{
    public function test_wrong_password_keeps_the_account(): void
    {
        $this->withToken($this->studentAccount->createToken('a')->plainTextToken)->deleteJson('/v1/app/me', ['password' => 'sai'])
            ->assertUnprocessable()->assertJsonPath('error.details.password.0', 'Mật khẩu không đúng.');

        $this->assertModelExists($this->studentAccount);
        $this->assertDatabaseCount('personal_access_tokens', 1);
    }

    public function test_student_loses_account_and_practice_data_but_keeps_training_records(): void
    {
        $past = $this->pastBooking();
        $upcoming = $this->makeSession()->bookings()->create(['student_id' => $this->student->id, 'status' => 'confirmed']);
        QuestionProgress::create(['student_id' => $this->student->id, 'question_number' => Question::query()->value('number'), 'is_correct' => true, 'attempts' => 1]);
        MockExam::create(['student_id' => $this->student->id, 'license_class_code' => 'B', 'questions' => [], 'answers' => [], 'total' => 30, 'pass_score' => 27, 'expires_at' => now()->addHour()]);
        $this->studentAccount->notifications()->create(['title' => 'a', 'body' => 'b']);
        $this->studentAccount->createToken('may-khac');

        $this->deleteAs($this->studentAccount->createToken('may-nay')->plainTextToken, 'mat-khau-hv')->assertOk();

        $this->assertModelMissing($this->studentAccount);
        foreach (['personal_access_tokens', 'question_progress', 'mock_exams'] as $table) {
            $this->assertDatabaseCount($table, 0);
        }
        $this->assertModelExists($this->student);
        $this->assertSame(BookingStatus::Confirmed, $past->fresh()->status);
        $this->assertSame(BookingStatus::StudentCancelled, $upcoming->fresh()->status);
        $this->assertSame(1, $this->teacherAccount->notifications()->where('title', 'Học viên hủy lịch')->count());
    }

    public function test_teacher_without_lessons_is_removed_completely(): void
    {
        $this->makeSession();

        $this->deleteAs($this->teacherAccount->createToken('a')->plainTextToken, 'mat-khau-gv')->assertOk();

        $this->assertModelMissing($this->teacherAccount);
        $this->assertModelMissing($this->teacher);
        $this->assertDatabaseCount('training_sessions', 0);
    }

    public function test_teacher_with_lessons_keeps_only_the_name_and_upcoming_students_are_told(): void
    {
        $this->teacher->update(['position' => TeacherPosition::Manager, 'email' => 'gv@example.test', 'vehicle_plate' => '15A-12345']);
        $past = $this->pastBooking();
        $session = $this->makeSession();
        $upcoming = $session->bookings()->create(['student_id' => $this->student->id, 'status' => 'pending']);

        $this->deleteAs($this->teacherAccount->createToken('a')->plainTextToken, 'mat-khau-gv')->assertOk();

        $this->assertModelMissing($this->teacherAccount);
        $teacher = $this->teacher->fresh();
        $this->assertSame([$this->teacher->name, '', null, null], [$teacher->name, $teacher->phone, $teacher->email, $teacher->vehicle_plate]);
        $this->assertSame([TeacherStatus::Rejected, TeacherPosition::Instructor], [$teacher->status, $teacher->position]);
        $this->assertModelExists($past);
        $this->assertNotNull(TrainingSession::find($session->id)->cancelled_at);
        $this->assertSame(BookingStatus::TeacherCancelled, $upcoming->fresh()->status);
        $this->assertSame(1, $this->studentAccount->notifications()->where('title', 'Ca học bị hủy')->count());
    }

    private function deleteAs(string $token, string $password): TestResponse
    {
        return $this->withToken($token)->deleteJson('/v1/app/me', ['password' => $password]);
    }
}
