<?php

namespace Tests\Feature;

use App\Services\ExamBuilder;
use App\Services\QuestionBank;
use Tests\TestCase;

class QuizTest extends TestCase
{
    private function begin(string $mode, string $class = 'B'): array
    {
        return $this->postJson('/thi-thu/api/bat-dau', ['class' => $class, 'mode' => $mode, 'filter' => 'all'])->assertOk()->json();
    }

    /** @return int[] số câu của phiên, đọc từ phía server */
    private function ids(string $quiz): array
    {
        return session("quizzes.{$quiz}.ids");
    }

    public function test_page_does_not_embed_questions_or_answers(): void
    {
        $question = app(QuestionBank::class)->find(1);

        $this->get('/thi-thu')->assertOk()->assertDontSee($question['q'])->assertDontSee($question['tip']);
        $this->assertSame([], glob(public_path('*.json')));
    }

    public function test_every_class_gets_a_valid_exam(): void
    {
        $bank = app(QuestionBank::class);

        foreach (config('quiz.classes') as $id => $class) {
            for ($run = 0; $run < 20; $run++) {
                $ids = app(ExamBuilder::class)->exam($class);

                $this->assertCount($class['total'], $ids, $id);
                $this->assertCount($class['total'], array_unique($ids), $id);
                $this->assertCount(1, array_filter($ids, fn ($i) => $bank->find($i)[$class['dl_key']]), $id);
            }
        }
    }

    public function test_study_reveals_answer_only_after_choosing_and_locks_first_choice(): void
    {
        $quiz = $this->begin('study')['quiz'];

        $this->postJson('/thi-thu/api/cau-hoi', ['quiz' => $quiz, 'index' => 0])
            ->assertOk()->assertJsonMissingPath('correct')->assertJsonMissingPath('tip')
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow');

        $this->postJson('/thi-thu/api/tra-loi', ['quiz' => $quiz, 'index' => 0, 'choice' => 0])
            ->assertOk()->assertJsonStructure(['choice', 'correct', 'tip']);
        $this->postJson('/thi-thu/api/tra-loi', ['quiz' => $quiz, 'index' => 0, 'choice' => 1])->assertJson(['choice' => 0]);
    }

    public function test_exam_never_reveals_answers_before_submit(): void
    {
        $quiz = $this->begin('exam')['quiz'];

        $this->postJson('/thi-thu/api/cau-hoi', ['quiz' => $quiz, 'index' => 0])
            ->assertOk()->assertJsonMissingPath('correct')->assertJsonMissingPath('tip')->assertJson(['critical' => false]);
        $this->postJson('/thi-thu/api/tra-loi', ['quiz' => $quiz, 'index' => 0, 'choice' => 0])->assertForbidden();
    }

    public function test_all_correct_passes_and_cannot_submit_twice(): void
    {
        $quiz = $this->begin('exam')['quiz'];
        $answers = array_map(fn ($id) => app(QuestionBank::class)->find($id)['correct'], $this->ids($quiz));

        $this->postJson('/thi-thu/api/nop-bai', ['quiz' => $quiz, 'answers' => $answers])
            ->assertOk()->assertJson(['passed' => true, 'score' => 50, 'wrong' => []]);
        $this->postJson('/thi-thu/api/nop-bai', ['quiz' => $quiz, 'answers' => $answers])->assertStatus(409);
    }

    public function test_blank_paper_fails_on_critical_question(): void
    {
        $quiz = $this->begin('exam', 'A1')['quiz'];

        $this->postJson('/thi-thu/api/nop-bai', ['quiz' => $quiz, 'answers' => []])
            ->assertOk()->assertJson(['passed' => false, 'score' => 0, 'failedCritical' => true])->assertJsonCount(40, 'wrong');
    }

    public function test_late_submission_does_not_pass(): void
    {
        $quiz = $this->begin('exam')['quiz'];
        $answers = array_map(fn ($id) => app(QuestionBank::class)->find($id)['correct'], $this->ids($quiz));

        $this->travel(34)->minutes();

        $this->postJson('/thi-thu/api/nop-bai', ['quiz' => $quiz, 'answers' => $answers])->assertJson(['late' => true, 'passed' => false]);
    }

    public function test_data_needs_a_quiz_session_and_blocks_outside_access(): void
    {
        $this->postJson('/thi-thu/api/cau-hoi', ['quiz' => str_repeat('a', 24), 'index' => 0])->assertStatus(410);
        $this->get('/thi-thu/api/hinh/'.str_repeat('a', 24).'/0')->assertNotFound();
        $this->withHeader('Sec-Fetch-Site', 'cross-site')
            ->postJson('/thi-thu/api/bat-dau', ['class' => 'B', 'mode' => 'study'])->assertForbidden();
    }

    public function test_image_is_served_only_inside_its_session(): void
    {
        $quiz = $this->postJson('/thi-thu/api/bat-dau', ['class' => 'B', 'mode' => 'study', 'filter' => 'ch5'])->json('quiz');
        $image = $this->postJson('/thi-thu/api/cau-hoi', ['quiz' => $quiz, 'index' => 0])->json('image');

        $this->assertStringStartsWith("/thi-thu/api/hinh/{$quiz}/0", $image);
        $this->get($image)->assertOk()->assertHeader('Content-Type', 'image/jpeg');
    }

    public function test_starting_is_rate_limited(): void
    {
        config(['quiz.limits.start_per_minute' => 2]);

        $this->begin('study');
        $this->begin('study');
        $this->postJson('/thi-thu/api/bat-dau', ['class' => 'B', 'mode' => 'study'])->assertStatus(429);
    }
}
