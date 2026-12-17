<?php

namespace Tests\Feature\App;

use App\Enums\SchoolStatus;
use App\Models\ExamSchool;
use App\Models\Lead;
use App\Models\LicenseClass;
use App\Models\MockExam;
use App\Models\Question;
use App\Models\QuestionProgress;
use PHPUnit\Framework\Attributes\DataProvider;

class GuestTest extends AppTestCase
{
    /** @return list<array{0: string}> */
    public static function publicPages(): array
    {
        return array_map(fn (string $page): array => [$page], ['home', 'courses', 'schedules', 'schools', 'tips', 'critical-questions', 'theory/classes']);
    }

    #[DataProvider('publicPages')]
    public function test_public_content_needs_no_login(string $page): void
    {
        $response = $this->getJson("/v1/app/guest/{$page}")->assertOk()->assertJsonStructure(['data', 'message', 'meta']);
        $this->assertStringNotContainsString('localhost', $response->getContent());
    }

    public function test_only_active_schools_are_listed_and_filtered_by_province(): void
    {
        $this->school->update(['province' => 'Đà Nẵng']);
        $other = ExamSchool::factory()->create(['province' => 'Lào Cai']);
        $hidden = ExamSchool::factory()->create(['province' => 'Đà Nẵng', 'status' => SchoolStatus::Pending]);

        $response = $this->getJson('/v1/app/guest/schools?province='.urlencode('Đà Nẵng'))->assertOk();
        $ids = array_column($response->json('data'), 'id');
        $this->assertContains($this->school->id, $ids);
        $this->assertNotContains($other->id, $ids);
        $this->assertNotContains($hidden->id, $ids);
        $this->assertContains('Lào Cai', $response->json('meta.provinces'));
    }

    public function test_practice_hides_answers_until_one_is_chosen_and_saves_nothing(): void
    {
        $response = $this->getJson('/v1/app/guest/theory/questions?license_class=B')->assertOk()->assertJsonCount(20, 'data')->assertJsonPath('meta.total', 600);
        $this->assertStringNotContainsString('correct', $response->getContent());
        $number = $response->json('data.0.number');
        $right = Question::find($number)->correct_index;

        $this->postJson('/v1/app/guest/theory/answers', ['license_class' => 'B', 'number' => $number, 'choice' => $right])
            ->assertOk()->assertJsonPath('data.is_correct', true)->assertJsonPath('data.correct_index', $right);
        $this->getJson('/v1/app/guest/theory/questions?license_class=B&filter=critical')->assertJsonPath('meta.total', 60);
        $this->getJson('/v1/app/guest/theory/questions?license_class=KHONG-CO')->assertNotFound()->assertJsonPath('error.code', 'license_class_not_found');
        $this->assertSame(0, QuestionProgress::count());
    }

    public function test_mock_exam_is_graded_from_the_ticket_without_storing_it(): void
    {
        $total = LicenseClass::query()->where('code', 'B')->value('total');
        $paper = $this->postJson('/v1/app/guest/theory/exams', ['license_class' => 'B'])->assertCreated()->assertJsonCount($total, 'data.questions');
        $this->assertStringNotContainsString('correct_index', $paper->getContent());
        $answers = collect($paper->json('data.questions'))->mapWithKeys(fn (array $question): array => [$question['number'] => Question::find($question['number'])->correct_index])->all();
        $submit = fn (array $answers) => $this->postJson('/v1/app/guest/theory/exams/submit', ['ticket' => $paper->json('data.ticket'), 'answers' => $answers]);

        $submit($answers)->assertOk()->assertJsonPath('data.exam.score', $total)->assertJsonPath('data.exam.passed', true)
            ->assertJsonPath('data.questions.0.choice', array_values($answers)[0]);
        $critical = collect($paper->json('data.questions'))->firstWhere('is_critical', true)['number'];
        $submit(array_diff_key($answers, [$critical => 1]))->assertOk()->assertJsonPath('data.exam.critical_failed', true)->assertJsonPath('data.exam.passed', false);
        $this->assertSame(0, MockExam::count());

        $this->travel(2)->hours();
        $submit($answers)->assertConflict()->assertJsonPath('error.code', 'exam_expired');
    }

    public function test_tampered_exam_ticket_is_rejected(): void
    {
        foreach (['sai', encrypt('khac'), base64_encode('{"guest_exam":1}')] as $ticket) {
            $this->postJson('/v1/app/guest/theory/exams/submit', ['ticket' => $ticket, 'answers' => []])
                ->assertUnprocessable()->assertJsonPath('error.code', 'invalid_ticket');
        }
    }

    public function test_starting_exams_is_rate_limited(): void
    {
        config(['quiz.limits.start_per_minute' => 1]);
        $this->postJson('/v1/app/guest/theory/exams', ['license_class' => 'B'])->assertCreated();
        $this->postJson('/v1/app/guest/theory/exams', ['license_class' => 'B'])->assertStatus(429)->assertJsonPath('error.code', 'rate_limited');
    }

    public function test_critical_question_detail_shows_the_answer_only_for_critical_questions(): void
    {
        $numbers = collect($this->getJson('/v1/app/guest/critical-questions')->assertJsonPath('meta.total', 60)->json('data'))
            ->flatMap(fn (array $group): array => $group['questions'])->pluck('number')->sort()->values();
        $this->getJson("/v1/app/guest/critical-questions/{$numbers[0]}")->assertOk()
            ->assertJsonPath('data.previous', null)->assertJsonPath('data.next', $numbers[1])->assertJsonPath('data.correct_index', Question::find($numbers[0])->correct_index);
        $normal = Question::query()->whereNotIn('number', $numbers)->min('number');
        $this->getJson("/v1/app/guest/critical-questions/{$normal}")->assertNotFound();
    }

    public function test_lead_from_the_app_reaches_the_lead_list(): void
    {
        $this->postJson('/v1/app/guest/leads', ['name' => 'Khách App'])->assertUnprocessable()->assertJsonPath('error.details.phone.0', 'Cần nhập số điện thoại.');
        $this->postJson('/v1/app/guest/leads', ['name' => 'Khách App', 'phone' => '0912345678', 'exam_school_id' => 999999])->assertUnprocessable();
        $this->postJson('/v1/app/guest/leads', ['name' => 'Khách App', 'phone' => '0912 345 678', 'exam_school_id' => $this->school->id, 'source' => 'manual'])->assertCreated();

        $lead = Lead::query()->latest('id')->first();
        $this->assertSame([Lead::SOURCE_APP, '0912345678', $this->school->id], [$lead->source, $lead->phone_normalized, $lead->exam_school_id]);
        $this->assertSame('App di động', $lead->webFormLabel());
    }
}
