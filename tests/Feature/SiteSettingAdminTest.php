<?php

namespace Tests\Feature;

use App\Enums\SettingType;
use App\Models\AdminUser;
use App\Models\SiteSetting;
use Database\Seeders\SiteSettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SiteSettingAdminTest extends TestCase
{
    use RefreshDatabase;

    private AdminUser $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake(SiteSetting::UPLOAD_DISK);
        $this->seed(SiteSettingSeeder::class);
        $this->admin = AdminUser::create(['name' => 'Quản trị', 'email' => 'admin@example.test', 'password' => 'long-secret-password', 'is_active' => true]);
    }

    public function test_image_settings_are_seeded_and_listed_with_their_type(): void
    {
        foreach (['hero_image', 'intro_image', 'intro_background', 'header_logo', 'footer_logo'] as $key) {
            $this->assertSame(SettingType::File, SiteSetting::findOrFail($key)->type);
        }

        $this->actingAs($this->admin, 'admin')->get('/admin/content/site')->assertOk()
            ->assertSee('Logo header')
            ->assertSee('File ảnh')
            ->assertSee(asset('images/logo-ami.webp'), false);
    }

    public function test_uploading_a_logo_replaces_it_on_the_website_and_removes_the_old_upload(): void
    {
        $this->actingAs($this->admin, 'admin')
            ->put('/admin/content/site/header_logo', ['value' => $this->png('logo-1.png')])
            ->assertRedirect('/admin/content/site');
        $first = SiteSetting::findOrFail('header_logo')->value;
        $this->assertStringStartsWith('uploads/settings/', $first);
        Storage::disk(SiteSetting::UPLOAD_DISK)->assertExists(substr($first, strlen('uploads/')));

        $this->put('/admin/content/site/header_logo', ['value' => $this->png('logo-2.png')])->assertRedirect();
        $second = SiteSetting::findOrFail('header_logo')->value;
        Storage::disk(SiteSetting::UPLOAD_DISK)->assertMissing(substr($first, strlen('uploads/')));
        Storage::disk(SiteSetting::UPLOAD_DISK)->assertExists(substr($second, strlen('uploads/')));

        $this->get('/')->assertOk()->assertSee(asset($second), false);
    }

    public function test_app_login_banner_is_changed_in_admin_and_returned_as_a_relative_path(): void
    {
        $this->getJson('/v1/app/config')->assertOk()->assertJsonPath('data.login_banner', '/images/app-login-banner.webp');

        $this->actingAs($this->admin, 'admin')
            ->put('/admin/content/site/app_login_banner', ['value' => $this->png('banner.png')])
            ->assertRedirect('/admin/content/site');

        $this->get('/admin/content/site/app_login_banner')->assertOk()->assertSee('App: banner màn đăng nhập')->assertSee('1280 × 714 px');
        $this->get('/admin/content/site/create')->assertOk()->assertDontSee('1280 × 714 px');

        $value = SiteSetting::findOrFail('app_login_banner')->value;
        $this->assertStringStartsWith('uploads/settings/', $value);
        $this->getJson('/v1/app/config')->assertOk()->assertJsonPath('data.login_banner', '/'.$value);
    }

    public function test_saving_an_image_setting_without_a_file_keeps_the_current_image(): void
    {
        $this->actingAs($this->admin, 'admin')->put('/admin/content/site/footer_logo', [])->assertRedirect();

        $this->assertSame('images/logo-ami.webp', SiteSetting::findOrFail('footer_logo')->value);
    }

    public function test_rejected_image_returns_to_the_dialog_form_and_shows_the_reason(): void
    {
        $form = '/admin/content/site/header_logo?modal=1';
        $tooLarge = UploadedFile::fake()->image('logo.png')->size(SettingType::MAX_FILE_KB + 1);
        $failed = new UploadedFile(__FILE__, 'logo.png', 'image/png', UPLOAD_ERR_INI_SIZE, true);

        $this->actingAs($this->admin, 'admin');
        foreach ([[$tooLarge, 'Ảnh không được vượt quá 5 MB.'], [$failed, 'Không tải được ảnh lên máy chủ.']] as [$file, $message]) {
            $this->from($form)->put('/admin/content/site/header_logo', ['modal' => 1, 'value' => $file])->assertRedirect($form);
            $this->get($form)->assertOk()->assertSee($message);
        }

        $this->assertSame('images/logo-ami.webp', SiteSetting::findOrFail('header_logo')->value);
    }

    public function test_request_over_the_server_limit_shows_a_readable_error_page(): void
    {
        $form = url('/admin/content/site/header_logo?modal=1');

        $this->withServerVariables(['CONTENT_LENGTH' => PHP_INT_MAX])->withHeader('referer', $form)
            ->put('/admin/content/site/header_logo')
            ->assertStatus(413)
            ->assertSee('vượt giới hạn của máy chủ')
            ->assertSee($form, false)
            ->assertDontSee('admin-frame-dialog', false);
    }

    public function test_values_are_validated_by_type(): void
    {
        $this->actingAs($this->admin, 'admin');

        $this->put('/admin/content/site/intro_image', ['value' => UploadedFile::fake()->createWithContent('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>')])->assertSessionHasErrors('value');
        $this->put('/admin/content/site/email', ['value' => 'khong-phai-email'])->assertSessionHasErrors('value');
        $this->put('/admin/content/site/stats', ['value' => '{sai json'])->assertSessionHasErrors('value');
        $this->post('/admin/content/site', ['key' => 'primary_color', 'type' => 'color', 'value' => 'red'])->assertSessionHasErrors('value');
        $this->post('/admin/content/site', ['key' => 'Mau Chinh', 'type' => 'color', 'value' => '#ad0909'])->assertSessionHasErrors('key');

        $this->assertSame('images/logo-ami.webp', SiteSetting::findOrFail('intro_image')->value);
        $this->assertDatabaseMissing('site_settings', ['key' => 'primary_color']);
    }

    public function test_admin_creates_a_typed_setting_whose_type_cannot_change_later(): void
    {
        $this->actingAs($this->admin, 'admin');

        $this->post('/admin/content/site', ['key' => 'primary_color', 'type' => 'color', 'value' => '#AD0909'])->assertRedirect('/admin/content/site');
        $setting = SiteSetting::findOrFail('primary_color');
        $this->assertSame(SettingType::Color, $setting->type);
        $this->assertSame('#AD0909', $setting->value);

        $this->put('/admin/content/site/primary_color', ['type' => 'text', 'value' => 'chữ thường'])->assertSessionHasErrors('value');
        $this->assertSame(SettingType::Color, $setting->fresh()->type);
    }

    public function test_text_setting_edit_shows_on_the_website(): void
    {
        $this->actingAs($this->admin, 'admin')->put('/admin/content/site/hotline', ['value' => ' 0900.111.222 '])->assertRedirect();

        $this->assertSame('0900.111.222', SiteSetting::findOrFail('hotline')->value);
        $this->get('/')->assertSee('0900.111.222');
    }

    /**
     * A real 1x1 PNG built from bytes, so the test does not need the GD extension.
     */
    private function png(string $name): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII='));
    }
}
