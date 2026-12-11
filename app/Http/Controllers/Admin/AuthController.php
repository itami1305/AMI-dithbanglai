<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function loginForm(): View
    {
        return $this->tryAction('mở trang đăng nhập', function () {
            return view('admin.login');
        });
    }

    public function login(Request $request): RedirectResponse
    {
        return $this->tryAction('đăng nhập', function () use ($request) {
            $credentials = $request->validate([
                'email' => ['required', 'email'],
                'password' => ['required', 'string'],
            ]);
            if (! Auth::guard('admin')->attempt($credentials + ['is_active' => true])) {
                return back()->withErrors(['email' => 'Thông tin đăng nhập không đúng hoặc tài khoản đã bị khóa.'])->onlyInput('email');
            }
            $request->session()->regenerate();

            return redirect()->intended(route('admin.dashboard'));
        });
    }

    public function logout(Request $request): RedirectResponse
    {
        return $this->tryAction('đăng xuất', function () use ($request) {
            Auth::guard('admin')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('admin.login');
        });
    }
}
