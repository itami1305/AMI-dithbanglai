<?php

namespace Tests\Feature\App;

use App\Models\ExamEvent;
use App\Models\LicenseClass;
use App\Models\MockExam;
use App\Models\Question;
use App\Models\SiteSetting;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class LearningTest extends AppTestCase
{
    public function test_theory_practice_never_leaks_answers_and_saves_progress(): void
    {
        $response = $this->asStudent()->getJson('/v1/app/student/theory/questions?filter=all')->assertOk()->assertJsonCount(20, 'data');
        $this->assertStringNotContainsString('correct', $response->getContent());
        $number = $response->json('data.0.number');
        $right = Question::find($number)->correct_index;

        $this->postJson('/v1/app/student/theory/answers', ['number' => $number, 'choice' => $right === 0 ? 1 : 0])->assertOk()->assertJsonPath('data.is_correct', false)->assertJsonPath('data.correct_index', $right);
        $this->getJson('/v1/app/student/theory/questions?filter=wrong')->assertJsonCount(1, 'data')->assertJsonPath('meta.total', 1);
        $this->postJson('/v1/app/student/theory/answers', ['number' => $number, 'choice' => $right])->assertOk()->assertJsonPath('data.is_correct', true);
        $this->getJson('/v1/app/student/theory/questions?filter=wrong')->assertJsonCount(0, 'data');
        $this->assertSame(2, (int) $this->student->questionProgress()->first()->attempts);

        $this->getJson('/v1/app/student/theory')->assertOk()->assertJsonPath('data.all.total', 600)->assertJsonPath('data.all.answered', 1)->assertJsonPath('data.critical.total', 60);
        $this->getJson("/v1/app/student/theory/questions?after={$number}")->assertJsonMissing(['number' => $number]);
        $this->postJson('/v1/app/student/theory/answers', ['number' => $number, 'choice' => 9])->assertUnprocessable();
        $this->postJson('/v1/app/student/theory/answers', ['number' => 9999, 'choice' => 0])->assertNotFound();
    }

    public function test_mock_exam_is_graded_on_the_server(): void
    {
        $total = LicenseClass::query()->where('code', 'B')->value('total');
        $paper = $this->asStudent()->postJson('/v1/app/student/theory/exams')->assertCreated()->assertJsonCount($total, 'data.questions');
        $this->assertStringNotContainsString('correct_index', $paper->getContent());
        $id = $paper->json('data.exam.id');
        $this->postJson('/v1/app/student/theory/exams')->assertCreated()->assertJsonPath('data.exam.id', $id);
        $answers = collect($paper->json('data.questions'))->mapWithKeys(fn (array $question): array => [$question['number'] => Question::find($question['number'])->correct_index])->all();

        $this->postJson("/v1/app/student/theory/exams/{$id}/submit", ['answers' => $answers])->assertOk()->assertJsonPath('data.exam.score', $total)->assertJsonPath('data.exam.passed', true);
        $this->postJson("/v1/app/student/theory/exams/{$id}/submit", ['answers' => []])->assertOk()->assertJsonPath('data.exam.score', $total);
        $this->getJson('/v1/app/student/theory/exams')->assertJsonPath('meta.total', 1);

        $critical = collect($paper->json('data.questions'))->firstWhere('is_critical', true)['number'];
        $copy = MockExam::find($id)->only(['student_id', 'license_class_code', 'questions', 'total', 'pass_score']);
        $second = MockExam::create($copy + ['expires_at' => now()->addMinutes(20)]);
        $this->postJson("/v1/app/student/theory/exams/{$second->id}/submit", ['answers' => array_diff_key($answers, [$critical => 1])])
            ->assertOk()->assertJsonPath('data.exam.score', $total - 1)->assertJsonPath('data.exam.critical_failed', true)->assertJsonPath('data.exam.passed', false);

        $late = MockExam::create($copy + ['expires_at' => now()->subMinutes(5)]);
        $this->postJson("/v1/app/student/theory/exams/{$late->id}/submit", ['answers' => []])->assertConflict()->assertJsonPath('error.code', 'exam_expired');
        $this->asStudent($this->makeStudent()[1])->getJson("/v1/app/student/theory/exams/{$id}")->assertNotFound();
    }

    public function test_question_images_need_a_valid_signature(): void
    {
        $number = Question::query()->whereNotNull('image')->min('number');
        $image = $this->asStudent()->getJson('/v1/app/student/theory/questions?after='.($number - 1))->json('data.0.image');
        $this->assertStringStartsWith('/v1/app/files/questions/', $image);
        $this->get($image)->assertOk();
        $this->getJson(strtok($image, '?'))->assertForbidden()->assertJsonStructure(['error' => ['code', 'message']]);
    }

    public function test_profile_update_is_limited_and_documents_are_private(): void
    {
        Storage::fake('local');
        $name = $this->student->name;
        $this->asStudent()->putJson('/v1/app/student/profile', ['email' => 'hv@example.test', 'address_detail' => 'Số 1', 'name' => 'Tên khác'])->assertOk()->assertJsonPath('data.email', 'hv@example.test')->assertJsonPath('data.name', $name);

        $this->postJson('/v1/app/student/documents', ['type' => 'photo', 'file' => UploadedFile::fake()->create('a.exe', 10)])->assertUnprocessable();
        $first = $this->postJson('/v1/app/student/documents', ['type' => 'photo', 'file' => UploadedFile::fake()->image('a.jpg')])->assertCreated()->json('data');
        $photo = collect($first)->firstWhere('type', 'photo');
        $this->assertSame('pending', $photo['status']);
        $this->get($photo['file'])->assertOk();
        $this->getJson(strtok($photo['file'], '?'))->assertForbidden();

        $this->postJson('/v1/app/student/documents', ['type' => 'photo', 'file' => UploadedFile::fake()->image('b.jpg')])->assertCreated();
        $this->assertCount(1, Storage::disk('local')->allFiles('student-documents'));
    }

    public function test_tuition_spreads_payments_over_installments(): void
    {
        SiteSetting::query()->findOrFail('app_bank_account')->update(['value' => '123']);
        $this->student->charges()->create(['name' => 'Trọn gói', 'amount' => 15_000_000]);
        $this->student->installments()->createMany([['name' => 'Đợt 1', 'amount' => 5_000_000, 'due_date' => today()->subMonth()], ['name' => 'Đợt 2', 'amount' => 10_000_000, 'due_date' => today()->subDay()]]);
        $this->student->payments()->create(['amount' => 8_000_000, 'paid_at' => today(), 'method' => 'cash']);

        $this->asStudent()->getJson('/v1/app/student/tuition')->assertOk()->assertJsonPath('data.debt', 7_000_000)
            ->assertJsonPath('data.installments.0.paid', true)->assertJsonPath('data.installments.1.remaining', 7_000_000)->assertJsonPath('data.installments.1.overdue', true)
            ->assertJsonPath('data.bank.content', 'AMI HV'.$this->student->id);
        $this->getJson('/v1/app/student/home')->assertOk()->assertJsonPath('data.debt', 7_000_000)->assertJsonPath('data.license_class', 'B');
        $this->getJson('/v1/app/student/tips')->assertOk()->assertJsonStructure(['data' => ['videos', 'tips']]);
    }

    public function test_teacher_exam_needs_eligible_students_and_stays_hidden_until_approved(): void
    {
        $body = ['name' => 'Sát hạch 1', 'license_class_code' => 'B', 'date' => today()->addDays(5)->toDateString(), 'time' => '07:30', 'location' => 'TT sát hạch'];
        $id = $this->asTeacher()->postJson('/v1/app/teacher/exams', $body)->assertCreated()->assertJsonPath('data.status', 'pending')->json('data.id');
        $this->postJson('/v1/app/teacher/exams', ['license_class_code' => 'D'] + $body)->assertUnprocessable();
        $this->getJson("/v1/app/teacher/exams/{$id}/candidates")->assertOk()->assertJsonPath('data.0.issues.0', 'Chưa lập học phí');
        $this->setPaidTuition($this->student);
        $issue = $this->getJson("/v1/app/teacher/exams/{$id}/candidates")->assertOk()->assertJsonCount(0, 'data.0.warnings')->json('data.0.issues.0');
        $this->assertStringContainsString('Km DAT trên đường còn thiếu 810 km', $issue);
        $this->postJson("/v1/app/teacher/exams/{$id}/students", ['student_id' => $this->student->id])->assertConflict()->assertJsonPath('error.code', 'exam_not_eligible');

        SiteSetting::query()->findOrFail('app_exam_block_volume')->update(['value' => false]);
        $this->getJson("/v1/app/teacher/exams/{$id}/candidates")->assertJsonCount(0, 'data.0.issues')->assertJsonCount(1, 'data.0.warnings');
        SiteSetting::query()->findOrFail('app_exam_block_volume')->update(['value' => true]);
        $this->completeVolume($this->student);
        $this->student->charges()->create(['name' => 'Gói', 'amount' => 1000]);
        $this->postJson("/v1/app/teacher/exams/{$id}/students", ['student_id' => $this->student->id])->assertConflict();
        $this->student->payments()->create(['amount' => 1000, 'paid_at' => today(), 'method' => 'cash']);
        $this->postJson("/v1/app/teacher/exams/{$id}/students", ['student_id' => $this->student->id])->assertOk()->assertJsonCount(1, 'data.students');

        $this->asStudent()->getJson('/v1/app/student/exams')->assertJsonCount(0, 'data');
        ExamEvent::find($id)->update(['status' => 'approved']);
        $this->getJson('/v1/app/student/exams')->assertJsonCount(1, 'data')->assertJsonCount(3, 'data.0.parts');
        $this->asTeacher()->postJson("/v1/app/teacher/exams/{$id}/students", ['student_id' => $this->makeStudent()[0]->id])->assertConflict()->assertJsonPath('error.code', 'exam_locked');

        $this->artisan('app:send-reminders')->assertSuccessful();
        $this->artisan('app:send-reminders')->assertSuccessful();
        $this->assertSame(1, $this->studentAccount->notifications()->where('title', 'Nhắc lịch thi')->count());
    }

    public function test_notifications_are_listed_and_marked_read(): void
    {
        $this->studentAccount->notifications()->createMany([['title' => 'A', 'body' => 'a'], ['title' => 'B', 'body' => 'b']]);
        $id = $this->asStudent()->getJson('/v1/app/notifications')->assertOk()->assertJsonPath('meta.total', 2)->json('data.0.id');
        $this->postJson('/v1/app/notifications/read', ['id' => $id])->assertJsonPath('data.updated', 1);
        $this->postJson('/v1/app/notifications/read')->assertJsonPath('data.updated', 1);
    }
}
