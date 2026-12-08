<?php

namespace Tests\Feature;

use App\Models\AdminUser;
use App\Models\Lead;
use App\Models\Question;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminOperationsTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    public function test_questions_and_leads_require_admin_login(): void
    {
        $this->get('/admin/questions')->assertRedirect();
        $this->get('/admin/leads')->assertRedirect();
        $this->put('/admin/questions/1', [])->assertRedirect();
    }

    public function test_admin_can_edit_question_and_its_set_membership(): void
    {
        $admin = AdminUser::create(['name' => 'Admin', 'email' => 'admin@example.test', 'password' => 'password', 'is_active' => true]);
        $question = Question::with('sets')->firstOrFail();
        $set = $question->sets->firstOrFail();
        $this->actingAs($admin, 'admin')->put('/admin/questions/'.$question->number, [
            'chapter_number' => $question->chapter_number,
            'slug' => $question->slug,
            'text' => 'Nội dung đã sửa',
            'options' => ['Đúng', 'Sai'],
            'correct_index' => 0,
            'explanation' => 'Giải thích mới',
            'explanation_status' => 'approved',
            'sets' => [$set->id],
            'critical_sets' => [$set->id],
        ])->assertRedirect();

        $question->refresh();
        $this->assertSame('Nội dung đã sửa', $question->text);
        $this->assertSame(['Đúng', 'Sai'], $question->options);
        $this->assertTrue((bool) $question->sets()->firstOrFail()->pivot->is_critical);
        $this->assertSame(1, $question->sets()->count());
    }

    public function test_question_edits_reach_public_critical_page(): void
    {
        $question = Question::query()->whereHas('sets', fn ($query) => $query->where('code', 'oto')->where('is_critical', true))->firstOrFail();
        $question->update(['text' => 'Câu hỏi cập nhật từ quản trị', 'explanation' => 'Giải thích cập nhật từ quản trị']);
        config(['quiz.critical_explanations' => 'approved']);

        $this->get('/cau-diem-liet/'.$question->slug)->assertOk()
            ->assertSee('Câu hỏi cập nhật từ quản trị')
            ->assertSee('Giải thích cập nhật từ quản trị');
    }

    public function test_invalid_answer_index_does_not_change_question(): void
    {
        $admin = AdminUser::create(['name' => 'Admin', 'email' => 'admin@example.test', 'password' => 'password', 'is_active' => true]);
        $question = Question::with('sets')->firstOrFail();
        $this->actingAs($admin, 'admin')->put('/admin/questions/'.$question->number, [
            'chapter_number' => $question->chapter_number,
            'slug' => $question->slug,
            'text' => 'Không được lưu',
            'options' => ['Đúng', 'Sai'],
            'correct_index' => 2,
            'sets' => [$question->sets->firstOrFail()->id],
        ])->assertSessionHasErrors('correct_index');
        $this->assertNotSame('Không được lưu', $question->fresh()->text);
    }

    public function test_admin_can_review_leads(): void
    {
        $admin = AdminUser::create(['name' => 'Admin', 'email' => 'admin@example.test', 'password' => 'password', 'is_active' => true]);
        Lead::create(['name' => 'Khách hàng', 'phone' => '0987654321', 'source' => 'web']);
        $this->actingAs($admin, 'admin')->get('/admin/leads')->assertOk()->assertSee('0987654321');
    }
}
