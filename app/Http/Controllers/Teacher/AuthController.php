<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Middleware\EnsureTeacherWeb;
use App\Models\AppAccount;
use App\Models\Lead;
use App\Support\ValidationMessages;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Đăng nhập web bằng chính tài khoản giáo viên của app (số điện thoại và mật khẩu). */
class AuthController extends TeacherWebController
{
    public function loginForm(): View|RedirectResponse
    {
        return $this->tryAction('mở trang đăng nhập', fn () => Auth::guard('teacher')->check() ? redirect()->route('teacher.home') : view('teacher.login'));
    }

    public function login(Request $request): RedirectResponse
    {
        return $this->tryAction('đăng nhập', function () use ($request) {
            $input = $request->validate([
                'phone' => ['required', 'string', 'max:20'],
                'password' => ['required', 'string', 'max:100'],
            ], ValidationMessages::ALL, ['phone' => 'số điện thoại', 'password' => 'mật khẩu']);

            // Lý do chỉ hiện khi mật khẩu đúng, để người lạ không dò được tình trạng tài khoản.
            $refused = null;
            $allowed = Auth::guard('teacher')->attemptWhen(
                ['role' => AppAccount::TEACHER, 'phone' => Lead::normalizePhone($input['phone']), 'password' => $input['password']],
                function (AppAccount $account) use (&$refused): bool {
                    $refused = match (true) {
                        ! $account->is_active => 'Tài khoản đã bị khóa. Vui lòng liên hệ AMI.',
                        ! $account->teacher?->isApproved() => 'Tài khoản chưa được duyệt. Bạn đăng nhập được sau khi trường hoặc AMI duyệt.',
                        default => null,
                    };

                    return $refused === null;
                },
            );
            if (! $allowed) {
                return back()->withErrors(['phone' => $refused ?? 'Số điện thoại hoặc mật khẩu không đúng.'])->onlyInput('phone');
            }

            $request->session()->regenerate();
            $this->markSession($request);
            $this->account()->forceFill(['last_login_at' => now()])->saveQuietly();

            return redirect()->route('teacher.home');
        });
    }

    public function logout(Request $request): RedirectResponse
    {
        return $this->tryAction('đăng xuất', function () use ($request) {
            Auth::guard('teacher')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('teacher.login');
        });
    }

    public function passwordForm(): View
    {
        return $this->tryAction('mở trang đổi mật khẩu', fn () => view('teacher.password', ['account' => $this->account()]));
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        return $this->tryAction('đổi mật khẩu', function () use ($request) {
            $input = $request->validate([
                'current_password' => ['required', 'string', 'max:100'],
                'password' => ['required', 'string', 'min:8', 'max:100', 'confirmed'],
            ], ValidationMessages::ALL, ['current_password' => 'mật khẩu hiện tại', 'password' => 'mật khẩu mới']);
            $account = $this->account();

            if (! Hash::check($input['current_password'], $account->password)) {
                throw ValidationException::withMessages(['current_password' => 'Mật khẩu hiện tại không đúng.']);
            }
            $account->update(['password' => $input['password']]);
            $request->session()->regenerate();
            $this->markSession($request);

            return redirect()->route('teacher.password')->with('status', 'Đã đổi mật khẩu. App và các trình duyệt khác đã bị đăng xuất.');
        });
    }

    private function markSession(Request $request): void
    {
        $request->session()->put(EnsureTeacherWeb::SESSION_KEY, EnsureTeacherWeb::mark($this->account()->password));
    }
}
