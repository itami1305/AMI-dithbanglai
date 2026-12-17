<?php

namespace App\Http\Middleware;

use App\Exceptions\ApiException;
use App\Models\AppAccount;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Chặn tài khoản bị khóa, sai vai trò, giáo viên chưa được duyệt và giáo viên không phải điều hành.
 * Dùng: EnsureAppRole::class, EnsureAppRole::class.':student', EnsureAppRole::class.':teacher,approved', EnsureAppRole::class.':teacher,manager'.
 */
class EnsureAppRole
{
    public function handle(Request $request, Closure $next, ?string $role = null, ?string $level = null): Response
    {
        $account = $request->user('sanctum');

        if (! $account instanceof AppAccount) {
            throw new ApiException(401, 'unauthenticated', 'Phiên đăng nhập đã hết hạn. Vui lòng đăng nhập lại.');
        }
        if (! $account->is_active) {
            throw new ApiException(403, 'account_locked', 'Tài khoản đã bị khóa. Vui lòng liên hệ AMI.');
        }
        if ($role !== null && $account->role !== $role) {
            throw new ApiException(403, 'wrong_role', $role === AppAccount::STUDENT ? 'Chức năng này dành cho học viên.' : 'Chức năng này dành cho giáo viên.');
        }
        if ($level !== null && ! $account->teacher?->isApproved()) {
            throw new ApiException(403, 'teacher_not_approved', 'Tài khoản giáo viên đang chờ trường hoặc AMI duyệt. Bạn sẽ dùng được chức năng này sau khi được duyệt.');
        }

        if ($level === 'manager' && ! $account->teacher->isManager()) {
            throw new ApiException(403, 'manager_only', 'Chức năng này dành cho giáo viên điều hành của trường.');
        }

        return $next($request);
    }
}
