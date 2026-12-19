<?php

namespace Tests\Feature;

use App\Models\AdminUser;
use App\Models\Course;
use App\Models\CoursePackage;
use App\Models\ExamSchedule;
use App\Models\ExamSchool;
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
        $this->get('/admin')->assertOk()->assertSee('Đăng ký tư vấn theo tháng');
        $this->get('/admin/content/courses')->assertOk();
        $admin->update(['is_active' => false]);
        $this->get('/admin')->assertRedirect('/admin/login');
    }

    public function test_sidebar_groups_modules_and_expands_current_section(): void
    {
        $admin = AdminUser::create(['name' => 'Admin', 'email' => 'admin@example.test', 'password' => 'long-secret-password', 'is_active' => true]);

        $this->actingAs($admin, 'admin')->get('/admin/content/courses')->assertOk()
            ->assertSee('Quản trị AMI')->assertSee('Khóa học')
            ->assertSee('aria-current="page"', false)
            ->assertSee('>Đề thi</span>', false)
            ->assertDontSee('href="'.route('admin.content.index', 'packages').'"', false);
        $this->actingAs($admin, 'admin')->get('/admin/questions')->assertOk()
            ->assertSee('aria-controls="admin-exam-menu"', false)
            ->assertSee('aria-current="page"', false);
        $this->actingAs($admin, 'admin')->get('/admin/content/classes')->assertOk()
            ->assertSee('aria-expanded="true" aria-controls="admin-exam-menu"', false)
            ->assertSee('id="admin-exam-menu" class="nav-exam-children"', false);
        $this->assertMatchesRegularExpression(
            '~href="'.preg_quote(route('admin.content.index', 'classes'), '~').'"\s+class="on"\s+aria-current="page"~',
            $this->get('/admin/content/classes')->getContent(),
        );
    }

    public function test_course_packages_can_be_edited_from_course_list_without_changing_other_fields(): void
    {
        $admin = AdminUser::create(['name' => 'Admin', 'email' => 'admin@example.test', 'password' => 'long-secret-password', 'is_active' => true]);
        $package = CoursePackage::firstOrFail();
        $course = Course::findOrFail($package->course_id);
        $editUrl = route('admin.content.courses.packages.edit', [$course, $package]);
        $updateUrl = route('admin.content.courses.packages.update', [$course, $package]);

        $this->actingAs($admin, 'admin')->get(route('admin.content.index', 'courses'))->assertOk()
            ->assertSee('href="'.$editUrl.'"', false);
        $this->get($editUrl)->assertOk()->assertSee($package->name)->assertSee('name="amount"', false)
            ->assertSee('name="description"', false)->assertDontSee('name="course_id"', false);
        $this->get($editUrl)->assertSee('name="benefit_groups[0][label]"', false)
            ->assertSee(e($package->benefit_groups[0]['items'][0]), false);
        $this->put($updateUrl, [
            'amount' => 125000,
            'description' => 'Mô tả mới',
            'benefit_groups' => [
                ['label' => '  QUYỀN LỢI MỚI ', 'items' => "Quyền lợi A\r\n\r\n  Quyền lợi B  \n"],
                'n5' => ['label' => 'ĐẶC QUYỀN', 'items' => 'Quyền lợi C'],
            ],
        ])->assertRedirect(route('admin.content.index', 'courses'));
        $this->assertSame(125000, $package->fresh()->amount);
        $this->assertSame('Mô tả mới', $package->fresh()->description);
        $this->assertSame([
            ['label' => 'QUYỀN LỢI MỚI', 'items' => ['Quyền lợi A', 'Quyền lợi B']],
            ['label' => 'ĐẶC QUYỀN', 'items' => ['Quyền lợi C']],
        ], $package->fresh()->benefit_groups);
        $this->get(route('courses.show', $course->slug))->assertOk()
            ->assertSee('QUYỀN LỢI MỚI')->assertSee('Quyền lợi B')->assertSee('ĐẶC QUYỀN');
        $this->put($updateUrl, ['amount' => -1, 'description' => ''])->assertSessionHasErrors(['amount', 'description', 'benefit_groups']);
        $this->put($updateUrl, ['amount' => 1, 'description' => 'x', 'benefit_groups' => [['label' => '', 'items' => "  \n "]]])
            ->assertSessionHasErrors(['benefit_groups.0.label', 'benefit_groups.0.items']);
        $this->assertSame(125000, $package->fresh()->amount);
        $otherCourse = Course::whereKeyNot($course->id)->firstOrFail();
        $this->get(route('admin.content.courses.packages.edit', [$otherCourse, $package]))->assertNotFound();
        $this->put(route('admin.content.courses.packages.update', [$otherCourse, $package]), ['amount' => 1, 'description' => 'Sai khóa'])->assertNotFound();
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

    public function test_admin_account_list_and_create_form_support_modal_and_direct_urls(): void
    {
        $admin = AdminUser::create(['name' => 'Quản trị', 'email' => 'admin@example.test', 'password' => 'long-secret-password', 'is_active' => true]);
        $this->actingAs($admin, 'admin')->get(route('admin.users.index'))->assertOk()
            ->assertSee($admin->email)->assertSee('href="'.route('admin.users.create').'"', false)
            ->assertSee('href="'.route('admin.users.edit', $admin).'"', false)
            ->assertDontSee('name="password"', false);
        $this->get(route('admin.users.create'))->assertOk()->assertSee('name="password"', false);
        $this->get(route('admin.users.create', ['modal' => 1]))->assertOk()->assertSee('modal-page', false);
        $this->get(route('admin.users.edit', $admin))->assertOk()->assertSee($admin->email);
        $this->post(route('admin.users.store'), [
            'name' => 'Biên tập', 'email' => 'editor@example.test', 'password' => 'another-long-password', 'password_confirmation' => 'another-long-password',
        ])->assertRedirect(route('admin.users.index'));
        $this->assertDatabaseHas('admin_users', ['email' => 'editor@example.test']);
    }

    public function test_schedule_requires_existing_school_and_displays_updated_school(): void
    {
        $admin = AdminUser::create(['name' => 'Admin', 'email' => 'school-schedule@example.test', 'password' => 'long-secret-password', 'is_active' => true]);
        $school = ExamSchool::create(['code' => 'HN02', 'name' => 'Trường cũ', 'province' => 'Hà Nội', 'address_detail' => 'Đường A']);
        $this->actingAs($admin, 'admin');
        $this->from(route('admin.content.index', ['schedules', 'create' => 1]))
            ->post(route('admin.content.store', 'schedules'), ['exam_school_id' => 99999, 'date' => '2027-01-09', 'license_classes' => '["A1"]'])
            ->assertSessionHasErrors('exam_school_id');
        $this->assertDatabaseCount('exam_schedules', 0);

        $this->post(route('admin.content.store', 'schedules'), ['exam_school_id' => $school->id, 'date' => '2027-01-09', 'license_classes' => '["A1"]'])
            ->assertRedirect(route('admin.content.index', 'schedules'));
        $this->get(route('admin.content.index', 'schedules'))->assertOk()->assertSee('Trường cũ');
        $school->update(['name' => 'Trường mới']);
        $this->get(route('admin.content.index', 'schedules'))->assertOk()->assertSee('Trường mới')->assertDontSee('Trường cũ');
        $this->get(route('admin.content.index', ['schedules', 'create' => 1]))->assertOk()->assertSee('name="exam_school_id"', false);
    }

    public function test_schedule_list_uses_equally_sized_icon_actions(): void
    {
        $school = ExamSchool::create(['code' => 'HN01', 'name' => 'Trường Hà Nội', 'province' => 'Hà Nội', 'address_detail' => 'Đường A']);
        ExamSchedule::create(['exam_school_id' => $school->id, 'date' => '2027-01-09', 'license_classes' => ['A1']]);
        $admin = AdminUser::create(['name' => 'Quản trị', 'email' => 'admin@example.test', 'password' => 'long-secret-password', 'is_active' => true]);
        $this->actingAs($admin, 'admin')->get(route('admin.content.index', 'schedules'))->assertOk()
            ->assertSee('class="row-actions"', false)->assertSee('class="btn gh icon-btn"', false)
            ->assertSee('class="btn danger icon-btn"', false)->assertSee('aria-label="Sửa lịch thi', false)
            ->assertSee('aria-label="Xóa lịch thi', false);
    }

    public function test_admin_can_create_second_account_and_edit_site(): void
    {
        $admin = AdminUser::create(['name' => 'Quản trị', 'email' => 'admin@example.test', 'password' => 'long-secret-password', 'is_active' => true]);
        $this->actingAs($admin, 'admin')->post('/admin/users', [
            'name' => 'Biên tập', 'email' => 'editor@example.test', 'password' => 'another-long-password', 'password_confirmation' => 'another-long-password',
        ])->assertRedirect();
        $this->assertDatabaseHas('admin_users', ['email' => 'editor@example.test']);
        $setting = SiteSetting::findOrFail('stats');
        $this->actingAs($admin, 'admin')->put('/admin/content/site/'.$setting->key, ['value' => json_encode(['test' => 'value'])])->assertRedirect();
        $this->assertSame(['test' => 'value'], $setting->fresh()->value);
    }

    public function test_site_settings_list_shows_key_vietnamese_label_and_value_preview(): void
    {
        $admin = AdminUser::create(['name' => 'Quản trị', 'email' => 'admin@example.test', 'password' => 'long-secret-password', 'is_active' => true]);
        SiteSetting::updateOrCreate(['key' => 'hotline'], ['value' => '0900.111.222']);
        SiteSetting::updateOrCreate(['key' => 'stats'], ['value' => [['value' => '98%', 'label' => 'Tỉ lệ đậu']]]);
        SiteSetting::updateOrCreate(['key' => 'description'], ['value' => str_repeat('Mô tả dài ', 40)]);

        $this->actingAs($admin, 'admin')->get('/admin/content/site')->assertOk()
            ->assertSeeInOrder(['Mã', 'Tên hiển thị', 'Giá trị'])
            ->assertSee('Số hotline')
            ->assertSee('0900.111.222')
            ->assertSee('98% Tỉ lệ đậu')
            ->assertDontSee(str_repeat('Mô tả dài ', 40));
    }

    public function test_admin_lists_use_the_shared_pagination_and_public_pages_keep_their_own(): void
    {
        $admin = AdminUser::create(['name' => 'Quản trị', 'email' => 'admin@example.test', 'password' => 'long-secret-password', 'is_active' => true]);
        foreach (range(1, 41) as $number) {
            AdminUser::create(['name' => "Biên tập {$number}", 'email' => "editor{$number}@example.test", 'password' => 'long-secret-password', 'is_active' => true]);
        }

        $total = AdminUser::count();
        $this->actingAs($admin, 'admin')->get('/admin/users?page=2')->assertOk()
            ->assertSee('class="pagination"', false)
            ->assertSee("Hiển thị 21–40 trong {$total} mục")
            ->assertSee('aria-current="page">2<', false)
            ->assertSee('page=3" rel="next"', false);

        foreach (range(1, 13) as $number) {
            ExamSchool::factory()->create();
        }
        $this->get(route('schools'))->assertOk()->assertSee('page=2', false)->assertDontSee('class="pagination"', false);
    }
}
