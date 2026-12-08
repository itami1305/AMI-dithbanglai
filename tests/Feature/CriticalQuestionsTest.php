<?php

namespace Tests\Feature;

use App\Services\CriticalQuestions;
use Tests\TestCase;

class CriticalQuestionsTest extends TestCase
{
    private function all(): array
    {
        return app(CriticalQuestions::class)->all();
    }

    public function test_exactly_sixty_questions_each_with_an_explanation_and_no_image(): void
    {
        $this->assertCount(60, $this->all());

        foreach ($this->all() as $id => $question) {
            $this->assertNotEmpty($question['explanation'], "Câu {$id} thiếu giải thích");
            // Trang công khai chưa hiển thị hình: nếu dữ liệu đổi và có hình thì phải bổ sung.
            $this->assertEmpty($question['image'], "Câu {$id} có hình");
        }
    }

    public function test_every_page_renders_question_and_answer_in_html(): void
    {
        foreach ($this->all() as $question) {
            $html = $this->get('/cau-diem-liet/'.$question['slug'])->assertOk()
                ->assertSee($question['q'])
                ->assertSee('Đáp án đúng: '.$question['options'][$question['correct']])
                ->getContent();

            $this->assertSame(1, substr_count($html, '<h1'));
        }
    }

    public function test_other_questions_stay_private(): void
    {
        $this->get('/cau-diem-liet/cau-1')->assertNotFound();
        $this->get('/cau-diem-liet/cau-9999')->assertNotFound();
        $this->get('/cau-diem-liet/abc')->assertNotFound();
    }

    public function test_wrong_slug_redirects_to_canonical_url(): void
    {
        $this->get('/cau-diem-liet/cau-19')->assertStatus(301)
            ->assertRedirect(route('critical.show', $this->all()[19]['slug']));
    }

    public function test_index_and_sitemap_link_all_pages(): void
    {
        $index = $this->get('/cau-diem-liet')->assertOk();
        $sitemap = $this->get('/sitemap.xml')->assertOk();

        foreach ($this->all() as $question) {
            $index->assertSee(route('critical.show', $question['slug']), false);
            $sitemap->assertSee(route('critical.show', $question['slug']), false);
        }
    }

    public function test_explanation_stays_hidden_until_approved(): void
    {
        $question = $this->all()[19];
        $url = '/cau-diem-liet/'.$question['slug'];

        config(['quiz.critical_explanations' => 'hidden']);
        $this->get($url)->assertDontSee($question['explanation'])->assertSee('content="index, follow', false);

        config(['quiz.critical_explanations' => 'draft']);
        $this->get($url)->assertSee($question['explanation'])->assertSee('Bản nháp')->assertSee('content="noindex', false);

        config(['quiz.critical_explanations' => 'approved']);
        $this->get($url)->assertSee($question['explanation'])->assertDontSee('Bản nháp')->assertSee('content="index, follow', false);
    }
}
