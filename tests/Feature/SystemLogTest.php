<?php

namespace Tests\Feature;

use App\Models\AdminUser;
use App\Models\Lead;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Monolog\Handler\TestHandler;
use Monolog\LogRecord;
use RuntimeException;
use Tests\TestCase;

class SystemLogTest extends TestCase
{
    use RefreshDatabase;

    private AdminUser $admin;

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('logging.audit_channel', 'audit_test');
        config()->set('logging.error_channel', 'errors_test');
        config()->set('logging.channels.audit_test', ['driver' => 'monolog', 'handler' => TestHandler::class]);
        config()->set('logging.channels.errors_test', ['driver' => 'monolog', 'handler' => TestHandler::class]);

        $this->admin = AdminUser::create(['name' => 'Quản trị', 'email' => 'admin@example.test', 'password' => 'long-secret-password', 'is_active' => true]);
    }

    public function test_login_failed_login_and_logout_are_audited_without_password(): void
    {
        $this->post('/admin/login', ['email' => 'admin@example.test', 'password' => 'wrong-password'])->assertSessionHasErrors('email');
        $this->post('/admin/login', ['email' => 'admin@example.test', 'password' => 'long-secret-password'])->assertRedirect();
        $this->post('/admin/logout')->assertRedirect('/admin/login');

        $records = $this->records('audit_test');
        $events = array_map(fn (LogRecord $record) => $record->message, $records);
        $this->assertSame(['auth.failed', 'auth.login', 'auth.logout'], array_values(array_filter($events, fn (string $event) => str_starts_with($event, 'auth.'))));

        $failed = $this->first($records, 'auth.failed');
        $this->assertSame('WARNING', $failed->level->getName());
        $this->assertSame('admin@example.test', $failed->context['email']);
        $this->assertNotEmpty($failed->context['request_id']);
        $this->assertNotEmpty($failed->context['ip']);
        $this->assertStringNotContainsString('wrong-password', json_encode($records));
    }

    public function test_data_changes_are_audited_with_actor_and_redacted_secrets(): void
    {
        $this->actingAs($this->admin, 'admin')->put("/admin/users/{$this->admin->id}", [
            'name' => 'Quản trị mới',
            'email' => 'admin@example.test',
            'password' => 'another-long-secret',
            'password_confirmation' => 'another-long-secret',
            'is_active' => 1,
        ])->assertRedirect('/admin/users');

        $updated = $this->first($this->records('audit_test'), 'data.updated');
        $this->assertSame('AdminUser', $updated->context['model']);
        $this->assertSame($this->admin->id, $updated->context['id']);
        $this->assertSame("admin#{$this->admin->id} admin@example.test", $updated->context['actor']);
        $this->assertSame('Quản trị', $updated->context['old']['name']);
        $this->assertSame('Quản trị mới', $updated->context['new']['name']);
        $this->assertSame('[ẩn]', $updated->context['new']['password']);
        $this->assertArrayNotHasKey('updated_at', $updated->context['new']);
    }

    public function test_system_error_in_admin_action_is_logged_in_detail_and_returns_reference(): void
    {
        Lead::creating(fn () => throw new RuntimeException('Mất kết nối giả lập'));

        $response = $this->actingAs($this->admin, 'admin')->from('/admin/leads/create')
            ->post('/admin/leads', ['name' => 'Nguyễn Văn A', 'phone' => '0912345678']);

        $response->assertRedirect('/admin/leads/create')->assertSessionHas('system_error');
        $this->assertDatabaseCount('leads', 0);

        $records = $this->records('errors_test');
        $this->assertCount(1, $records);
        $error = $records[0];
        $this->assertSame('ERROR', $error->level->getName());
        $this->assertStringContainsString('tạo lead', $error->message);
        $this->assertSame(RuntimeException::class, $error->context['exception']);
        $this->assertSame('Mất kết nối giả lập', $error->context['message']);
        $this->assertStringContainsString('SystemLogTest.php', $error->context['file']);
        $this->assertNotEmpty($error->context['trace']);
        $this->assertSame('*******678', $error->context['input']['phone']);
        $this->assertStringContainsString($error->context['request_id'], session('system_error'));
    }

    public function test_system_error_in_public_form_uses_the_form_error_bag(): void
    {
        Lead::creating(fn () => throw new RuntimeException('Lỗi ghi dữ liệu'));

        $this->from('/lien-he')->post(route('lead.store'), ['name' => 'Khách', 'phone' => '0912345678', 'source' => 'contact'])
            ->assertRedirect('/lien-he')
            ->assertSessionHasErrors('system', null, 'lead');

        $this->assertCount(1, $this->records('errors_test'));
    }

    public function test_validation_errors_are_not_logged_as_system_errors(): void
    {
        $this->actingAs($this->admin, 'admin')->post('/admin/leads', ['name' => ''])->assertSessionHasErrors(['name', 'phone']);

        $this->assertSame([], $this->records('errors_test'));
    }

    /**
     * @return list<LogRecord>
     */
    private function records(string $channel): array
    {
        return Log::channel($channel)->getLogger()->getHandlers()[0]->getRecords();
    }

    /**
     * @param  list<LogRecord>  $records
     */
    private function first(array $records, string $message): LogRecord
    {
        foreach ($records as $record) {
            if ($record->message === $message) {
                return $record;
            }
        }

        $this->fail("Không có dòng log {$message}.");
    }
}
