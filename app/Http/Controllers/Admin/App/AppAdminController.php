<?php

namespace App\Http\Controllers\Admin\App;

use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Models\AppAccount;
use App\Models\Student;
use App\Models\Teacher;
use Closure;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/** Phần dùng chung của các trang quản trị app di động. */
abstract class AppAdminController extends Controller
{
    /**
     * tryAction, đồng thời đổi lỗi nghiệp vụ của dịch vụ app thành lỗi hiện trên form.
     */
    protected function tryApp(string $action, Closure $callback): mixed
    {
        return $this->tryAction($action, function () use ($callback) {
            try {
                return $callback();
            } catch (ApiException $e) {
                throw ValidationException::withMessages(['app' => $e->getMessage()]);
            }
        });
    }

    /**
     * Về lại trang vừa thao tác, giữ chế độ modal.
     *
     * @param  array<string, mixed>  $parameters
     */
    protected function done(Request $request, string $route, array $parameters, string $status): RedirectResponse
    {
        return redirect()->route($route, $parameters + ($request->boolean('modal') ? ['modal' => 1, 'saved' => 1] : []))->with('status', $status);
    }

    /** Tạo tài khoản app hoặc đặt lại mật khẩu; số đăng nhập luôn theo số trong hồ sơ. */
    protected function saveAppAccount(Request $request, Student|Teacher $owner): string
    {
        $password = $request->validate(['password' => ['required', 'string', 'min:8', 'max:100']], ['password.min' => 'Mật khẩu cần ít nhất 8 ký tự.', 'password.required' => 'Cần nhập mật khẩu.'])['password'];
        $isStudent = $owner instanceof Student;
        $exists = $owner->account !== null;

        try {
            AppAccount::query()->updateOrCreate(
                [$isStudent ? 'student_id' : 'teacher_id' => $owner->id],
                ['role' => $isStudent ? AppAccount::STUDENT : AppAccount::TEACHER, 'phone' => $owner->phone, 'password' => $password],
            );
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['password' => "Số {$owner->phone} đã được dùng cho một tài khoản app khác cùng vai trò."]);
        }

        return $exists ? 'Đã đặt lại mật khẩu. Các thiết bị đang đăng nhập đã bị đăng xuất.' : "Đã tạo tài khoản app, đăng nhập bằng số {$owner->phone}.";
    }

    protected function toggleAppAccount(Student|Teacher $owner): string
    {
        $account = $owner->account ?? abort(404);
        $account->update(['is_active' => ! $account->is_active]);

        return $account->is_active ? 'Đã mở khóa tài khoản app.' : 'Đã khóa tài khoản app, mọi thiết bị bị đăng xuất.';
    }
}
