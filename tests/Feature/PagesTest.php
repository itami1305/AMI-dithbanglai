<?php

namespace Tests\Feature;

use App\Enums\SchoolStatus;
use App\Models\AdminUser;
use App\Models\ExamSchedule;
use App\Models\ExamSchool;
use App\Models\Lead;
use App\Models\Tip;
use App\Models\Video;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PagesTest extends TestCase
{
    use RefreshDatabase;

    public static function pages(): array
    {
        return [['/'], ['/khoa-hoc'], ['/khoa-hoc/hang-a1'], ['/khoa-hoc/hang-b'], ['/khoa-hoc/hang-c1-c'], ['/lich-thi'], ['/truong-thi'], ['/thi-thu'], ['/meo-thi'], ['/lien-he'], ['/chinh-sach-bao-mat'], ['/xoa-tai-khoan']];
    }

    #[DataProvider('pages')]
    public function test_page_renders_with_seo_tags(string $url): void
    {
        $html = $this->get($url)->assertOk()->getContent();

        $this->assertSame(1, substr_count($html, '<h1'), "{$url} phải có đúng một thẻ h1");
        foreach (['<meta name="description"', '<link rel="canonical"', 'property="og:image"', 'application/ld+json'] as $tag) {
            $this->assertStringContainsString($tag, $html);
        }
    }

    public function test_home_shows_intro_and_tip_video_players_with_active_videos_in_order(): void
    {
        Video::query()->delete();
        Video::factory()->create(['title' => 'Video rút gọn', 'youtube_url' => 'https://youtu.be/abcdefghijk?si=x', 'sort_order' => 20]);
        Video::factory()->create(['title' => 'Video có link', 'youtube_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ&t=10', 'sort_order' => 10]);
        Video::factory()->upcoming()->create(['title' => 'Video sắp có', 'sort_order' => 30]);
        Video::factory()->inactive()->create(['title' => 'Video đã ẩn']);
        Video::factory()->tip()->create(['title' => 'Mẹo đỗ sa hình', 'youtube_url' => 'https://youtu.be/zyxwvutsrqp']);

        $this->get('/')->assertOk()
            ->assertSeeInOrder(['id="video"', 'data-video-id="dQw4w9WgXcQ"', 'data-video-id="abcdefghijk"', 'Video sắp có', 'id="video-meo-thi"', 'Video mẹo thi', 'data-video-id="zyxwvutsrqp"'], false)
            ->assertSee('Sắp ra mắt')
            ->assertDontSee('Video đã ẩn');
    }

    public function test_home_hides_video_sections_without_active_videos(): void
    {
        Video::query()->delete();
        Video::factory()->inactive()->create();
        Video::factory()->tip()->inactive()->create();

        $this->get('/')->assertOk()->assertDontSee('id="video"', false)->assertDontSee('id="video-meo-thi"', false);
    }

    public function test_tips_page_shows_active_tips_and_tip_videos(): void
    {
        Tip::query()->delete();
        Video::query()->delete();
        Tip::factory()->create(['title' => 'Mẹo thứ hai', 'content' => '<ul><li><strong>Nhì ưu:</strong> xe ưu tiên</li></ul>', 'sort_order' => 20]);
        Tip::factory()->create(['title' => 'Mẹo thứ nhất', 'sort_order' => 10]);
        Tip::factory()->inactive()->create(['title' => 'Mẹo đã ẩn']);
        Video::factory()->tip()->create(['youtube_url' => 'dQw4w9WgXcQ']);

        $this->get('/meo-thi')->assertOk()
            ->assertSeeInOrder(['01', 'Mẹo thứ nhất', '02', 'Mẹo thứ hai', '<strong>Nhì ưu:</strong>', 'id="video-meo-thi"', 'data-video-id="dQw4w9WgXcQ"'], false)
            ->assertDontSee('Mẹo đã ẩn');
    }

    public function test_google_analytics_only_when_configured(): void
    {
        config(['site.ga_id' => null]);
        $this->get('/')->assertDontSee('googletagmanager');

        config(['site.ga_id' => 'G-TEST123']);
        $this->get('/')->assertSee('gtag/js?id=G-TEST123', false);
    }

    public function test_sitemap_and_robots(): void
    {
        $this->get('/sitemap.xml')->assertOk()->assertSee(route('courses.show', 'hang-b'), false);
        $this->get('/robots.txt')->assertOk()->assertSee('Sitemap:');
        $this->get('/khong-co-trang-nay')->assertNotFound();
    }

    public function test_schedule_filters_on_server(): void
    {
        $school = ExamSchool::create(['code' => 'CT01', 'name' => 'Trường Cần Thơ', 'province' => 'Cần Thơ', 'address_detail' => 'Đường C']);
        ExamSchedule::create(['exam_school_id' => $school->id, 'date' => '2027-01-23', 'license_classes' => ['A1']]);

        $this->get('/lich-thi?tinh=Cần Thơ&hang=A1')->assertOk()->assertSee('1 lịch thi phù hợp')->assertSee('Trường Cần Thơ');
        $this->get('/lich-thi?hang[]=x')->assertOk();
        $school->delete();
        $this->assertDatabaseCount('exam_schedules', 0);
    }

    public function test_lead_is_saved(): void
    {
        $this->post('/dang-ky-tu-van', ['name' => 'Học viên thử', 'phone' => '0900 000 000', 'source' => 'contact'])
            ->assertSessionHas('lead_sent');

        $this->assertDatabaseHas('leads', ['name' => 'Học viên thử']);
    }

    public function test_school_page_lists_active_schools_by_province(): void
    {
        $hanoi = ExamSchool::factory()->create(['name' => 'Trường Hà Nội']);
        $danang = ExamSchool::factory()->create(['name' => 'Trường Đà Nẵng', 'province_code' => '13', 'province' => 'Đà Nẵng']);
        ExamSchool::factory()->create(['name' => 'Trường Đình Chỉ', 'status' => SchoolStatus::Suspended]);

        $this->get('/truong-thi?tinh=Thành phố Hà Nội')->assertOk()
            ->assertSee('1 trường tại Hà Nội')
            ->assertSee('data-school-id="'.$hanoi->id.'"', false)
            ->assertDontSee($danang->name)
            ->assertDontSee('Trường Đình Chỉ');
        // Without JavaScript the card link reloads the page with the popup open and the school filled in.
        $this->get('/truong-thi?truong='.$hanoi->id)->assertOk()
            ->assertSee('name="exam_school_id" value="'.$hanoi->id.'"', false)
            ->assertSee('justify-center p-4"', false);
        $this->get('/truong-thi')->assertOk()->assertDontSee('justify-center p-4"', false);
        $this->get('/lich-thi')->assertOk()->assertDontSee('Trường Hà Nội');
    }

    public function test_school_registration_is_saved_with_chosen_school(): void
    {
        $school = ExamSchool::factory()->create();

        $this->post('/dang-ky-tu-van', ['name' => 'Học viên', 'phone' => '0900000000', 'source' => 'school', 'exam_school_id' => $school->id])
            ->assertSessionHasNoErrors()->assertSessionHas('lead_sent', 'school');

        $lead = Lead::sole();
        $this->assertSame(['school', $school->id], [$lead->source, $lead->exam_school_id]);

        $admin = AdminUser::create(['name' => 'Admin', 'email' => 'lead@example.test', 'password' => 'password-long', 'is_active' => true]);
        $this->actingAs($admin, 'admin')->get(route('admin.leads.show', $lead))->assertOk()
            ->assertSee('Trường đăng ký')->assertSee($school->name)->assertSee('Form đăng ký trường');
    }

    public function test_school_registration_requires_an_active_school(): void
    {
        $suspended = ExamSchool::factory()->create(['status' => SchoolStatus::Suspended]);

        $this->post('/dang-ky-tu-van', ['name' => 'A', 'phone' => '0900000000', 'source' => 'school'])
            ->assertSessionHasErrorsIn('lead', 'exam_school_id');
        $this->post('/dang-ky-tu-van', ['name' => 'A', 'phone' => '0900000000', 'source' => 'school', 'exam_school_id' => $suspended->id])
            ->assertSessionHasErrorsIn('lead', 'exam_school_id');
        $this->post('/dang-ky-tu-van', ['name' => 'B', 'phone' => '0900000000', 'source' => 'contact', 'exam_school_id' => $suspended->id])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('leads', ['name' => 'B', 'exam_school_id' => null]);
        $this->assertDatabaseCount('leads', 1);
    }

    public function test_bad_phone_and_bot_are_not_saved(): void
    {
        $this->post('/dang-ky-tu-van', ['name' => 'A', 'phone' => 'abc', 'source' => 'contact'])
            ->assertSessionHasErrorsIn('lead', 'phone');
        $this->post('/dang-ky-tu-van', ['name' => 'Bot', 'phone' => '0900000000', 'source' => 'contact', 'website' => 'x']);

        $this->assertDatabaseCount('leads', 0);
    }
}
