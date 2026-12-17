<?php

namespace Tests\Feature\App;

use App\Models\AppClientLog;
use App\Models\Teacher;
use Illuminate\Support\Facades\Schema;

class AuthTest extends AppTestCase
{
    public function test_login_returns_token_and_every_response_follows_the_shared_shape(): void
    {
        $response = $this->postJson('/v1/app/auth/login', ['role' => 'student', 'phone' => $this->student->phone, 'password' => 'mat-khau-hv', 'device' => 'Pixel'])
            ->assertOk()->assertJsonStructure(['data' => ['token', 'account' => ['id', 'role', 'name', 'phone']], 'message', 'meta'])
            ->assertJsonPath('data.account.role', 'student');

        $this->withToken($response->json('data.token'))->getJson('/v1/app/me')->assertOk()->assertJsonPath('data.name', $this->student->name);
    }

    public function test_wrong_password_wrong_role_and_locked_account_are_rejected(): void
    {
        $body = ['role' => 'student', 'phone' => $this->student->phone, 'password' => 'sai'];
        $this->postJson('/v1/app/auth/login', $body)->assertUnauthorized()->assertJsonPath('error.code', 'invalid_credentials')
            ->assertJsonStructure(['error' => ['code', 'message', 'details', 'request_id']]);
        $this->postJson('/v1/app/auth/login', ['role' => 'teacher', 'password' => 'mat-khau-hv'] + $body)->assertUnauthorized();

        $this->studentAccount->update(['is_active' => false]);
        $this->postJson('/v1/app/auth/login', ['password' => 'mat-khau-hv'] + $body)->assertForbidden()->assertJsonPath('error.code', 'account_locked');
    }

    public function test_login_is_rate_limited_per_phone(): void
    {
        $body = ['role' => 'student', 'phone' => $this->student->phone, 'password' => 'sai'];
        foreach (range(1, 5) as $ignored) {
            $this->postJson('/v1/app/auth/login', $body)->assertUnauthorized();
        }
        $this->postJson('/v1/app/auth/login', $body)->assertStatus(429)->assertJsonPath('error.code', 'rate_limited');
    }

    public function test_validation_messages_are_vietnamese(): void
    {
        $this->postJson('/v1/app/auth/login', ['role' => 'student'])->assertUnprocessable()
            ->assertJsonPath('error.code', 'validation_failed')->assertJsonPath('error.details.phone.0', 'Cần nhập số điện thoại.');
    }

    public function test_locking_or_logging_out_ends_the_session(): void
    {
        $token = $this->studentAccount->createToken('a')->plainTextToken;
        $this->withToken($token)->postJson('/v1/app/auth/logout')->assertOk();
        $this->assertDatabaseCount('personal_access_tokens', 0);

        $this->studentAccount->createToken('b');
        $this->studentAccount->fresh()->update(['is_active' => false]);
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_missing_token_and_unknown_path_return_the_error_shape(): void
    {
        $this->getJson('/v1/app/me')->assertUnauthorized()->assertJsonPath('error.code', 'unauthenticated');
        $this->getJson('/v1/app/khong-co')->assertNotFound()->assertJsonPath('error.code', 'route_not_found');
    }

    public function test_password_change_requires_the_current_one_and_ends_other_devices(): void
    {
        $this->studentAccount->createToken('khac');
        $token = $this->studentAccount->createToken('nay')->plainTextToken;
        $this->withToken($token)->putJson('/v1/app/auth/password', ['current_password' => 'sai', 'password' => 'mat-khau-moi'])
            ->assertUnprocessable()->assertJsonPath('error.details.current_password.0', 'Mật khẩu hiện tại không đúng.');
        $this->withToken($token)->putJson('/v1/app/auth/password', ['current_password' => 'mat-khau-hv', 'password' => 'mat-khau-moi'])->assertOk();
        $this->assertSame(['nay'], $this->studentAccount->tokens()->pluck('name')->all());
    }

    public function test_teacher_registers_and_waits_for_approval(): void
    {
        $body = ['name' => 'Nguyễn Văn Dạy', 'phone' => '0911222333', 'password' => 'mat-khau-gv', 'exam_school_id' => $this->school->id, 'license_classes' => ['B']];
        $token = $this->postJson('/v1/app/auth/register-teacher', $body)->assertCreated()->assertJsonPath('data.account.teacher_status', 'pending')->json('data.token');
        $this->postJson('/v1/app/auth/register-teacher', $body)->assertConflict()->assertJsonPath('error.code', 'phone_taken');
        $this->assertSame(1, Teacher::query()->where('phone', '0911222333')->count());

        $this->withToken($token)->getJson('/v1/app/teacher/profile')->assertOk()->assertJsonPath('data.teacher.status', 'pending');
        $this->withToken($token)->getJson('/v1/app/teacher/dashboard')->assertForbidden()->assertJsonPath('error.code', 'teacher_not_approved');
    }

    public function test_roles_cannot_cross_over(): void
    {
        $this->asStudent()->getJson('/v1/app/teacher/dashboard')->assertForbidden()->assertJsonPath('error.code', 'wrong_role');
        $this->asTeacher()->getJson('/v1/app/student/home')->assertForbidden()->assertJsonPath('error.code', 'wrong_role');
    }

    public function test_client_logs_are_stored_once_and_masked(): void
    {
        $log = ['client_id' => '0b2f6a3e-1c9b-4e0a-9d51-2f0d2a7f8c11', 'level' => 'error', 'code' => 'render_error', 'message' => 'Lỗi của 0912345678, CCCD 001099012345', 'screen' => '/home', 'occurred_at' => now()->toIso8601String()];
        $this->postJson('/v1/app/client-logs', ['logs' => [$log]])->assertOk();
        $this->postJson('/v1/app/client-logs', ['logs' => [$log]])->assertOk();

        $this->assertSame(1, AppClientLog::count());
        $this->assertStringNotContainsString('0912345678', AppClientLog::first()->message);
        $this->assertStringNotContainsString('001099012345', AppClientLog::first()->message);
    }

    public function test_unexpected_error_hides_internal_details(): void
    {
        Schema::drop('app_notifications');
        $response = $this->asStudent()->getJson('/v1/app/notifications')->assertJsonStructure(['error' => ['code', 'message', 'request_id']]);
        $this->assertGreaterThanOrEqual(500, $response->status());
        $this->assertStringNotContainsString('app_notifications', $response->getContent());
    }

    public function test_config_is_public(): void
    {
        $this->getJson('/v1/app/config')->assertOk()->assertJsonStructure(['data' => ['hotline', 'zalo', 'maintenance', 'min_version', 'login_banner']]);
        $this->getJson('/v1/app/registration-options')->assertOk()->assertJsonFragment(['id' => $this->school->id]);
    }
}
