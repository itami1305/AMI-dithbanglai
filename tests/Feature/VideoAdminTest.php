<?php

namespace Tests\Feature;

use App\Enums\VideoKind;
use App\Models\AdminUser;
use App\Models\SiteSetting;
use App\Models\Video;
use Database\Seeders\VideoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VideoAdminTest extends TestCase
{
    use RefreshDatabase;

    private AdminUser $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Video::query()->delete(); // Một số test khác chạy DatabaseSeeder cho cả tiến trình; bắt đầu từ bảng trống.
        $this->admin = AdminUser::create(['name' => 'Quản trị', 'email' => 'admin@example.test', 'password' => 'long-secret-password', 'is_active' => true]);
    }

    public function test_intro_list_shows_only_intro_videos_in_order(): void
    {
        Video::factory()->create(['title' => 'Video thứ hai', 'sort_order' => 20]);
        Video::factory()->upcoming()->create(['title' => 'Video thứ nhất', 'sort_order' => 10]);
        Video::factory()->tip()->create(['title' => 'Video mẹo']);

        $this->actingAs($this->admin, 'admin')->get('/admin/content/videos')->assertOk()
            ->assertSeeInOrder(['Video thứ nhất', 'Video thứ hai'])
            ->assertDontSee('Video mẹo');
    }

    public function test_admin_adds_an_intro_video_that_appears_on_the_home_page(): void
    {
        $this->actingAs($this->admin, 'admin')->post('/admin/content/videos', [
            'title' => 'Giới thiệu sân tập', 'youtube_url' => 'https://youtu.be/dQw4w9WgXcQ', 'sort_order' => 5, 'is_active' => 1,
        ])->assertRedirect('/admin/content/videos');

        $this->assertSame(VideoKind::Intro, Video::sole()->kind);
        $this->get('/')->assertOk()->assertSee('data-video-id="dQw4w9WgXcQ"', false);
    }

    public function test_admin_adds_a_tip_video_from_the_tips_page(): void
    {
        $this->actingAs($this->admin, 'admin')->post('/admin/content/tips/videos', [
            'title' => 'Mẹo ghép ngang', 'youtube_url' => 'dQw4w9WgXcQ', 'sort_order' => 1, 'is_active' => 1,
        ])->assertRedirect('/admin/content/tips');

        $this->assertSame(VideoKind::Tip, Video::sole()->kind);
        $this->get('/admin/content/tips')->assertOk()->assertSee('Mẹo ghép ngang');
    }

    public function test_video_without_link_is_saved_as_upcoming(): void
    {
        $this->actingAs($this->admin, 'admin')->post('/admin/content/videos', [
            'title' => 'Sắp có', 'youtube_url' => '', 'sort_order' => 1, 'is_active' => 1,
        ])->assertRedirect();

        $this->assertNull(Video::sole()->youtube_url);
    }

    public function test_link_that_is_not_youtube_is_rejected(): void
    {
        $this->actingAs($this->admin, 'admin')->from('/admin/content/videos/create')->post('/admin/content/videos', [
            'title' => 'Sai link', 'youtube_url' => 'https://example.com/watch?v=dQw4w9WgXcQ', 'sort_order' => 1, 'is_active' => 1,
        ])->assertSessionHasErrors('youtube_url');

        $this->assertDatabaseCount('videos', 0);
    }

    public function test_admin_updates_and_hides_a_video(): void
    {
        $video = Video::factory()->create(['title' => 'Cũ']);

        $this->actingAs($this->admin, 'admin')->put("/admin/content/videos/{$video->id}", [
            'title' => 'Mới', 'youtube_url' => 'dQw4w9WgXcQ', 'sort_order' => 3, 'is_active' => 0, 'modal' => 1,
        ])->assertRedirect("/admin/content/videos/{$video->id}/edit?modal=1&saved=1");

        $video->refresh();
        $this->assertSame('Mới', $video->title);
        $this->assertFalse($video->is_active);
        $this->get('/')->assertDontSee('id="video"', false);
    }

    public function test_a_video_cannot_be_edited_through_the_other_list(): void
    {
        $tipVideo = Video::factory()->tip()->create();

        $this->actingAs($this->admin, 'admin')->get("/admin/content/videos/{$tipVideo->id}/edit")->assertNotFound();
        $this->delete("/admin/content/videos/{$tipVideo->id}")->assertNotFound();
        $this->get("/admin/content/tips/videos/{$tipVideo->id}/edit")->assertOk();
        $this->assertModelExists($tipVideo);
    }

    public function test_admin_deletes_a_video(): void
    {
        $video = Video::factory()->tip()->create();

        $this->actingAs($this->admin, 'admin')->delete("/admin/content/tips/videos/{$video->id}")->assertRedirect('/admin/content/tips');

        $this->assertModelMissing($video);
    }

    public function test_guest_cannot_manage_videos(): void
    {
        $this->get('/admin/content/videos')->assertRedirect();
        $this->post('/admin/content/tips/videos', ['title' => 'x'])->assertRedirect();
        $this->assertDatabaseCount('videos', 0);
    }

    public function test_seeder_moves_the_old_videos_setting_and_seeds_each_list_once(): void
    {
        SiteSetting::create(['key' => 'videos', 'type' => 'json', 'value' => [
            ['title' => 'Từ cấu hình cũ', 'youtube' => 'https://youtu.be/dQw4w9WgXcQ'],
            ['title' => 'Chưa có link', 'youtube' => null],
        ]]);

        $this->seed(VideoSeeder::class);
        $this->seed(VideoSeeder::class);

        $this->assertSame(['Từ cấu hình cũ', 'Chưa có link'], Video::query()->shown(VideoKind::Intro)->pluck('title')->all());
        $this->assertSame(2, Video::query()->where('kind', VideoKind::Tip->value)->count());
        $this->assertNull(SiteSetting::find('videos'));
    }

    public function test_youtube_links_are_parsed_to_video_ids(): void
    {
        foreach ([
            'https://www.youtube.com/watch?v=dQw4w9WgXcQ&t=10' => 'dQw4w9WgXcQ',
            'https://m.youtube.com/watch?feature=share&v=dQw4w9WgXcQ' => 'dQw4w9WgXcQ',
            'https://youtu.be/dQw4w9WgXcQ?si=abc' => 'dQw4w9WgXcQ',
            'https://www.youtube.com/shorts/dQw4w9WgXcQ' => 'dQw4w9WgXcQ',
            'dQw4w9WgXcQ' => 'dQw4w9WgXcQ',
            'https://vimeo.com/123456789' => null,
            'https://example.com/embed/dQw4w9WgXcQ' => null,
        ] as $link => $id) {
            $this->assertSame($id, Video::parseYoutubeId($link), $link);
        }
    }
}
