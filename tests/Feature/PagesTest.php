<?php

namespace Tests\Feature;

use App\Models\ExamSchedule;
use App\Models\ExamSchool;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PagesTest extends TestCase
{
    use RefreshDatabase;

    public static function pages(): array
    {
        return [['/'], ['/khoa-hoc'], ['/khoa-hoc/hang-a1'], ['/khoa-hoc/hang-b'], ['/khoa-hoc/hang-c1-c'], ['/lich-thi'], ['/thi-thu'], ['/meo-thi'], ['/lien-he']];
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
        $school = ExamSchool::create(['code' => 'CT01', 'name' => 'Trường Cần Thơ', 'province' => 'Cần Thơ', 'address' => 'Đường C']);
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

    public function test_bad_phone_and_bot_are_not_saved(): void
    {
        $this->post('/dang-ky-tu-van', ['name' => 'A', 'phone' => 'abc', 'source' => 'contact'])
            ->assertSessionHasErrorsIn('lead', 'phone');
        $this->post('/dang-ky-tu-van', ['name' => 'Bot', 'phone' => '0900000000', 'source' => 'contact', 'website' => 'x']);

        $this->assertDatabaseCount('leads', 0);
    }
}
