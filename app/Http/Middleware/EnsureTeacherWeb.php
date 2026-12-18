<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Trang quản trị của giáo viên: chặn ngay khi tài khoản bị khóa, bị ngừng duyệt hoặc đã đổi mật khẩu ở nơi khác.
 * Dùng: EnsureTeacherWeb::class, EnsureTeacherWeb::class.':manager' cho phần chỉ giáo viên điều hành được vào.
 */
class EnsureTeacherWeb
{
    /** Khóa phiên giữ dấu mật khẩu lúc đăng nhập; mật khẩu đổi thì phiên cũ hết hiệu lực. */
    public const SESSION_KEY = 'teacher_password_mark';

    public function handle(Request $request, Closure $next, ?string $level = null): Response
    {
        $account = Auth::guard('teacher')->user();
        $sameLogin = hash_equals(self::mark($account->password), (string) $request->session()->get(self::SESSION_KEY));

        if (! $account->is_active || ! $account->teacher?->isApproved() || ! $sameLogin) {
            Auth::guard('teacher')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('teacher.login')->withErrors(['phone' => $sameLogin
                ? 'Tài khoản đã bị khóa hoặc không còn được duyệt. Vui lòng liên hệ AMI.'
                : 'Mật khẩu đã được đổi. Vui lòng đăng nhập lại.']);
        }
        abort_if($level === 'manager' && ! $account->teacher->isManager(), 403, 'Chức năng này dành cho giáo viên điều hành của trường.');

        return $next($request);
    }

    /** Không đưa thẳng chuỗi băm mật khẩu vào file phiên. */
    public static function mark(string $passwordHash): string
    {
        return hash_hmac('sha256', $passwordHash, (string) config('app.key'));
    }
}
