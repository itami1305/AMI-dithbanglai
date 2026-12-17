<?php

namespace Tests\Feature;

use App\Models\AdminUser;
use App\Models\Tip;
use Database\Seeders\TipSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TipAdminTest extends TestCase
{
    use RefreshDatabase;

    private AdminUser $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Tip::query()->delete(); // Một số test khác chạy DatabaseSeeder cho cả tiến trình; bắt đầu từ bảng trống.
        $this->admin = AdminUser::create(['name' => 'Quản trị', 'email' => 'admin@example.test', 'password' => 'long-secret-password', 'is_active' => true]);
    }

    public function test_tips_page_lists_tips_and_tip_videos(): void
    {
        Tip::factory()->create(['title' => 'Mẹo sau', 'sort_order' => 20]);
        Tip::factory()->create(['title' => 'Mẹo trước', 'sort_order' => 10]);

        $this->actingAs($this->admin, 'admin')->get('/admin/content/tips')->assertOk()
            ->assertSeeInOrder(['Danh sách mẹo', 'Mẹo trước', 'Mẹo sau', 'Video mẹo thi']);
    }

    public function test_admin_adds_a_tip_and_its_html_is_cleaned(): void
    {
        $this->actingAs($this->admin, 'admin')->post('/admin/content/tips', [
            'title' => 'Mẹo mới',
            'content' => '<ul><li onclick="x()"><strong>Từ khóa:</strong> Bị nghiêm cấm<script>alert(1)</script></li></ul>',
            'sort_order' => 5,
            'is_active' => 1,
        ])->assertRedirect('/admin/content/tips');

        $this->assertSame('<ul><li><strong>Từ khóa:</strong> Bị nghiêm cấm</li></ul>', Tip::sole()->content);
        $this->get('/meo-thi')->assertOk()->assertSee('<strong>Từ khóa:</strong> Bị nghiêm cấm', false)->assertDontSee('alert(1)', false);
    }

    public function test_tip_with_only_empty_markup_is_rejected(): void
    {
        $this->actingAs($this->admin, 'admin')->from('/admin/content/tips/create')->post('/admin/content/tips', [
            'title' => 'Trống', 'content' => '<p><br></p>', 'sort_order' => 1, 'is_active' => 1,
        ])->assertSessionHasErrors('content');

        $this->assertDatabaseCount('tips', 0);
    }

    public function test_admin_updates_hides_and_deletes_a_tip(): void
    {
        $tip = Tip::factory()->create(['title' => 'Cũ']);

        $this->actingAs($this->admin, 'admin')->put("/admin/content/tips/{$tip->id}", [
            'title' => 'Mới', 'content' => '<p>Nội dung</p>', 'sort_order' => 1, 'is_active' => 0, 'modal' => 1,
        ])->assertRedirect("/admin/content/tips/{$tip->id}/edit?modal=1&saved=1");
        $this->assertFalse($tip->refresh()->is_active);
        $this->get('/meo-thi')->assertDontSee('Mới');

        $this->delete("/admin/content/tips/{$tip->id}")->assertRedirect('/admin/content/tips');
        $this->assertModelMissing($tip);
    }

    public function test_guest_cannot_manage_tips(): void
    {
        $this->get('/admin/content/tips')->assertRedirect();
        $this->post('/admin/content/tips', ['title' => 'x', 'content' => '<p>x</p>'])->assertRedirect();
        $this->assertDatabaseCount('tips', 0);
    }

    public function test_seeder_adds_the_default_tips_once(): void
    {
        $this->seed(TipSeeder::class);
        $this->seed(TipSeeder::class);

        $this->assertSame(3, Tip::count());
        $this->assertSame('Mẹo chọn đáp án nhanh (Từ khóa vàng)', Tip::query()->shown()->value('title'));
    }

    public function test_migration_hides_simulation_exam_content(): void
    {
        $old = Tip::factory()->create(['title' => 'Mẹo 120 tình huống mô phỏng (Căn điểm 5/5)', 'is_active' => true]);
        $kept = Tip::factory()->create(['title' => 'Mẹo thi sa hình', 'is_active' => true]);

        (require glob(database_path('migrations/*_remove_simulation_exam_content.php'))[0])->up();

        $this->assertFalse($old->fresh()->is_active);
        $this->assertTrue($kept->fresh()->is_active);
    }
}
