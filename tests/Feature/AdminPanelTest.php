<?php

namespace Tests\Feature;

use App\Models\AdminUser;
use App\Models\Course;
use App\Models\LicenseClass;
use App\Models\Question;
use App\Models\SiteSetting;
use App\Services\QuestionBank;
use Database\Seeders\AdminUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    public function test_admin_seed_creates_login_once_without_overwriting_existing_credentials(): void
    {
        config()->set('admin.seed.email', 'seed-admin@example.test');
        config()->set('admin.seed.password', 'initial-secret');

        $this->seed(AdminUserSeeder::class);
        $admin = AdminUser::where('email', 'seed-admin@example.test')->firstOrFail();
        $this->assertTrue($admin->is_active);
        $this->post('/admin/login', ['email' => $admin->email, 'password' => 'initial-secret'])->assertRedirect();

        $admin->update(['name' => 'Đã chỉnh sửa', 'password' => 'changed-secret', 'is_active' => false]);
        config()->set('admin.seed.password', 'another-secret');
        $this->seed(AdminUserSeeder::class);

        $this->assertSame(1, AdminUser::where('email', $admin->email)->count());
        $this->assertSame('Đã chỉnh sửa', $admin->fresh()->name);
        $this->assertFalse($admin->fresh()->is_active);
        $this->assertTrue(password_verify('changed-secret', $admin->fresh()->password));
    }

    public function test_admin_seed_skips_missing_or_invalid_credentials(): void
    {
        config()->set('admin.seed.email', 'seed-admin@example.test');
        config()->set('admin.seed.password', null);
        $this->seed(AdminUserSeeder::class);

        config()->set('admin.seed.email', 'invalid-email');
        config()->set('admin.seed.password', 'initial-secret');
        $this->seed(AdminUserSeeder::class);

        $this->assertDatabaseCount('admin_users', 0);
    }

    public function test_login_requires_active_account_and_protects_content(): void
    {
        $admin = AdminUser::create(['name' => 'Quản trị', 'email' => 'admin@example.test', 'password' => 'long-secret-password', 'is_active' => true]);
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->post('/admin/login', ['email' => $admin->email, 'password' => 'wrong'])->assertSessionHasErrors();
        $this->post('/admin/login', ['email' => $admin->email, 'password' => 'long-secret-password'])->assertRedirect();
        $this->get('/admin')->assertOk()->assertSee('Quản trị nội dung');
        $this->get('/admin/content/courses')->assertOk();
        $admin->update(['is_active' => false]);
        $this->get('/admin')->assertRedirect('/admin/login');
    }

    public function test_sidebar_groups_modules_and_expands_current_section(): void
    {
        $admin = AdminUser::create(['name' => 'Admin', 'email' => 'admin@example.test', 'password' => 'long-secret-password', 'is_active' => true]);

        $this->actingAs($admin, 'admin')->get('/admin/content/courses')->assertOk()
            ->assertSee('Nội dung website')->assertSee('Đào tạo &amp; sát hạch', false)
            ->assertSee('class="active"  open', false)
            ->assertSee('href="'.route('admin.content.index', 'packages').'"', false);
        $this->actingAs($admin, 'admin')->get('/admin/questions')->assertOk()
            ->assertSee('aria-current="page"', false);
    }

    public function test_admin_can_update_api_content_and_cannot_self_deactivate(): void
    {
        $admin = AdminUser::create(['name' => 'Quản trị', 'email' => 'admin@example.test', 'password' => 'long-secret-password', 'is_active' => true]);
        $course = Course::firstOrFail();
        $data = $course->only(['slug', 'code', 'name', 'title', 'kicker', 'icon', 'button_label', 'description', 'seo_description', 'price_note', 'sort_order']);
        $data += ['featured' => 0, 'is_active' => 1, 'features' => json_encode($course->features)];
        $data['name'] = 'Khóa đã cập nhật';
        $this->actingAs($admin, 'admin')->put('/admin/content/courses/'.$course->id, $data)->assertRedirect();
        $this->assertSame('Khóa đã cập nhật', $course->fresh()->name);
        $this->actingAs($admin, 'admin')->put('/admin/users/'.$admin->id, [
            'name' => $admin->name, 'email' => $admin->email, 'is_active' => 0,
        ])->assertSessionHasErrors('is_active');
        $this->assertTrue($admin->fresh()->is_active);
    }

    public function test_public_pages_use_admin_course_and_site_changes(): void
    {
        $course = Course::firstOrFail();
        $course->update(['title' => 'Khóa học kiểm chứng', 'features' => ['<script>alert(1)</script>']]);
        SiteSetting::whereKey('name')->firstOrFail()->update(['value' => 'Tên website mới']);

        $this->get('/khoa-hoc')->assertOk()->assertSee('Khóa học kiểm chứng')
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertDontSee('<script>alert(1)</script>', false);
        $this->get('/')->assertOk()->assertSee('Tên website mới');
    }

    public function test_quiz_uses_active_admin_class_and_preserves_started_exam_settings(): void
    {
        $class = LicenseClass::where('code', 'B')->firstOrFail();
        $class->update(['minutes' => 12, 'pass_score' => 2, 'total' => 2, 'critical_count' => 1,
            'structure' => [['chapters' => [1, 2, 3, 4, 5, 6], 'count' => 1]]]);

        $this->get('/thi-thu')->assertOk()->assertSee('data-minutes="12"', false);
        $quiz = $this->postJson('/thi-thu/api/bat-dau', ['class' => 'B', 'mode' => 'exam'])->assertOk()
            ->assertJson(['total' => 2, 'seconds' => 720])->json('quiz');
        $ids = session("quizzes.{$quiz}.ids");
        $answers = array_map(fn ($id) => app(QuestionBank::class)->find($id)['correct'], $ids);
        $class->update(['is_active' => false, 'pass_score' => 1]);

        $this->postJson('/thi-thu/api/bat-dau', ['class' => 'B', 'mode' => 'exam'])->assertUnprocessable();
        $this->postJson('/thi-thu/api/nop-bai', ['quiz' => $quiz, 'answers' => $answers])
            ->assertOk()->assertJson(['pass' => 2, 'passed' => true, 'score' => 2]);
        $this->get('/thi-thu')->assertOk()->assertDontSee('value="B"', false);
    }

    public function test_admin_question_edit_is_used_by_quiz(): void
    {
        $question = Question::where('number', 1)->firstOrFail();
        $question->update(['text' => 'Câu hỏi mới cho ôn thi']);
        $quiz = $this->postJson('/thi-thu/api/bat-dau', ['class' => 'B', 'mode' => 'study'])->assertOk()->json('quiz');
        $index = array_search(1, session("quizzes.{$quiz}.ids"), true);
        $this->assertNotFalse($index);
        $this->postJson('/thi-thu/api/cau-hoi', ['quiz' => $quiz, 'index' => $index])
            ->assertOk()->assertJson(['text' => 'Câu hỏi mới cho ôn thi']);
    }

    public function test_admin_can_create_second_account_and_edit_site(): void
    {
        $admin = AdminUser::create(['name' => 'Quản trị', 'email' => 'admin@example.test', 'password' => 'long-secret-password', 'is_active' => true]);
        $this->actingAs($admin, 'admin')->post('/admin/users', [
            'name' => 'Biên tập', 'email' => 'editor@example.test', 'password' => 'another-long-password', 'password_confirmation' => 'another-long-password',
        ])->assertRedirect();
        $this->assertDatabaseHas('admin_users', ['email' => 'editor@example.test']);
        $setting = SiteSetting::firstOrFail();
        $this->actingAs($admin, 'admin')->put('/admin/content/site/'.$setting->key, ['value' => json_encode(['test' => 'value'])])->assertRedirect();
        $this->assertSame(['test' => 'value'], $setting->fresh()->value);
    }
}
