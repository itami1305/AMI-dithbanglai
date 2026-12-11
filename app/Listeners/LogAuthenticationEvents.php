<?php

namespace App\Listeners;

use App\Support\SystemLog;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;

/**
 * Ghi nhật ký mọi lần đăng nhập, đăng nhập thất bại, bị khóa tạm và đăng xuất.
 */
class LogAuthenticationEvents
{
    public function handleLogin(Login $event): void
    {
        SystemLog::audit('auth.login', [
            'guard' => $event->guard,
            'user_id' => $event->user->getAuthIdentifier(),
            'email' => $event->user->email ?? null,
            'remember' => $event->remember,
        ]);
    }

    public function handleFailed(Failed $event): void
    {
        SystemLog::audit('auth.failed', [
            'guard' => $event->guard,
            'email' => $event->credentials['email'] ?? null,
            'user_id' => $event->user?->getAuthIdentifier(),
            'reason' => $event->user ? 'sai mật khẩu hoặc tài khoản bị khóa' : 'không tìm thấy tài khoản',
        ], 'warning');
    }

    public function handleLockout(Lockout $event): void
    {
        SystemLog::audit('auth.lockout', ['email' => $event->request->input('email')], 'warning');
    }

    public function handleLogout(Logout $event): void
    {
        SystemLog::audit('auth.logout', [
            'guard' => $event->guard,
            'user_id' => $event->user?->getAuthIdentifier(),
            'email' => $event->user->email ?? null,
        ]);
    }
}
