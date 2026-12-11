<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UsersController extends Controller
{
    public function index(): View
    {
        return $this->tryAction('tải danh sách tài khoản', function () {
            return view('admin.users', ['users' => AdminUser::orderBy('name')->paginate(20)]);
        });
    }

    public function create(): View
    {
        return $this->tryAction('mở form tạo tài khoản', function () {
            return view('admin.user-form', ['user' => null]);
        });
    }

    public function edit(AdminUser $user): View
    {
        return $this->tryAction('mở tài khoản để sửa', function () use ($user) {
            return view('admin.user-form', compact('user'));
        });
    }

    public function store(Request $request): RedirectResponse
    {
        return $this->tryAction('tạo tài khoản quản trị', function () use ($request) {
            $data = $request->validate([
                'name' => ['required', 'string', 'max:255'],
                'email' => ['required', 'email', 'max:255', 'unique:admin_users,email'],
                'password' => ['required', 'string', 'min:12', 'confirmed'],
            ]);
            unset($data['password_confirmation']);
            AdminUser::create($data);

            return redirect()->route('admin.users.index')->with('status', 'Đã tạo tài khoản quản trị.');
        });
    }

    public function update(Request $request, AdminUser $user): RedirectResponse
    {
        return $this->tryAction('cập nhật tài khoản quản trị', function () use ($request, $user) {
            $data = $request->validate([
                'name' => ['required', 'string', 'max:255'],
                'email' => ['required', 'email', 'max:255', Rule::unique('admin_users', 'email')->ignore($user->id)],
                'password' => ['nullable', 'string', 'min:12', 'confirmed'],
                'is_active' => ['required', 'boolean'],
            ]);
            if ($user->is($request->user('admin')) && ! $data['is_active']) {
                return back()->withErrors(['is_active' => 'Không thể tự khóa tài khoản đang đăng nhập.']);
            }
            if (! $data['is_active'] && AdminUser::where('is_active', true)->count() <= 1) {
                return back()->withErrors(['is_active' => 'Phải còn ít nhất một tài khoản đang hoạt động.']);
            }
            if (empty($data['password'])) {
                unset($data['password']);
            }
            $user->update($data);

            return redirect()->route('admin.users.index')->with('status', 'Đã cập nhật tài khoản.');
        });
    }
}
