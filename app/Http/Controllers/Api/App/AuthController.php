<?php

namespace App\Http\Controllers\Api\App;

use App\Enums\SchoolStatus;
use App\Exceptions\ApiException;
use App\Http\Controllers\Api\ApiController;
use App\Http\Resources\App\AccountResource;
use App\Models\AppAccount;
use App\Models\Lead;
use App\Models\Teacher;
use App\Services\App\AccountDeletion;
use App\Services\App\TeacherApproval;
use App\Support\SystemLog;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class AuthController extends ApiController
{
    public const PHONE_RULE = 'regex:/^\+?[0-9][0-9 .\-]{7,16}[0-9]$/';

    private const ATTRIBUTES = [
        'role' => 'vai trò', 'phone' => 'số điện thoại', 'password' => 'mật khẩu', 'current_password' => 'mật khẩu hiện tại',
        'name' => 'họ tên', 'email' => 'email', 'exam_school_id' => 'trường', 'license_classes' => 'hạng được dạy',
        'license_classes.*' => 'hạng được dạy', 'vehicle_plate' => 'biển số xe', 'vehicle_type' => 'loại xe', 'device' => 'tên thiết bị',
    ];

    public function login(Request $request): JsonResponse
    {
        return $this->attempt('đăng nhập', function () use ($request) {
            $input = $this->input($request, [
                'role' => ['required', Rule::in([AppAccount::STUDENT, AppAccount::TEACHER])],
                'phone' => ['required', 'string', 'max:20'],
                'password' => ['required', 'string', 'max:100'],
                'device' => ['nullable', 'string', 'max:100'],
            ], self::ATTRIBUTES);

            $account = AppAccount::query()->where('role', $input['role'])->where('phone', Lead::normalizePhone($input['phone']))->first();
            // Luôn kiểm tra mật khẩu để thời gian trả lời không lộ số điện thoại có tài khoản hay không.
            $valid = Hash::check($input['password'], $account?->password ?? self::dummyHash());

            if (! $account || ! $valid) {
                SystemLog::audit('auth.failed', ['guard' => 'app', 'role' => $input['role'], 'user_id' => $account?->id], 'warning');
                throw new ApiException(401, 'invalid_credentials', 'Số điện thoại hoặc mật khẩu không đúng. Hãy kiểm tra cả vai trò đã chọn.');
            }
            if (! $account->is_active) {
                SystemLog::audit('auth.failed', ['guard' => 'app', 'user_id' => $account->id, 'reason' => 'tài khoản bị khóa'], 'warning');
                throw new ApiException(403, 'account_locked', 'Tài khoản đã bị khóa. Vui lòng liên hệ AMI.');
            }

            return $this->success($this->session($account, $input['device'] ?? null));
        });
    }

    public function registerTeacher(Request $request, TeacherApproval $approval): JsonResponse
    {
        return $this->attempt('đăng ký giáo viên', function () use ($request, $approval) {
            $input = $this->input($request, [
                'name' => ['required', 'string', 'max:100'],
                'phone' => ['required', 'string', self::PHONE_RULE],
                'email' => ['nullable', 'email', 'max:150'],
                'password' => ['required', 'string', 'min:8', 'max:100'],
                'exam_school_id' => ['required', 'integer', Rule::exists('exam_schools', 'id')->where('status', SchoolStatus::Active->value)],
                'license_classes' => ['required', 'array', 'min:1'],
                'license_classes.*' => ['string', Rule::exists('license_classes', 'code')],
                'vehicle_plate' => ['nullable', 'string', 'max:20'],
                'vehicle_type' => ['nullable', 'string', 'max:50'],
                'device' => ['nullable', 'string', 'max:100'],
            ], self::ATTRIBUTES);

            try {
                $account = DB::transaction(function () use ($input, $approval): AppAccount {
                    // Tự đăng ký luôn là giáo viên dạy; vai trò điều hành chỉ admin cấp.
                    $teacher = Teacher::create($input);
                    $account = AppAccount::create(['role' => AppAccount::TEACHER, 'teacher_id' => $teacher->id, 'phone' => $input['phone'], 'password' => $input['password']]);
                    $approval->announce($teacher);

                    return $account;
                });
            } catch (UniqueConstraintViolationException) {
                throw new ApiException(409, 'phone_taken', 'Số điện thoại này đã có tài khoản giáo viên. Hãy đăng nhập.');
            }

            return $this->created($this->session($account, $input['device'] ?? null), 'Đã đăng ký. Giáo viên điều hành của trường hoặc AMI sẽ duyệt tài khoản.');
        });
    }

    public function me(Request $request): JsonResponse
    {
        return $this->attempt('tải tài khoản', fn () => $this->success(new AccountResource($this->account($request))));
    }

    public function logout(Request $request): JsonResponse
    {
        return $this->attempt('đăng xuất', function () use ($request) {
            $account = $this->account($request);
            $account->currentAccessToken()->delete();
            SystemLog::audit('auth.logout', ['guard' => 'app', 'user_id' => $account->id]);

            return $this->success(message: 'Đã đăng xuất.');
        });
    }

    public function changePassword(Request $request): JsonResponse
    {
        return $this->attempt('đổi mật khẩu', function () use ($request) {
            $input = $this->input($request, [
                'current_password' => ['required', 'string', 'max:100'],
                'password' => ['required', 'string', 'min:8', 'max:100'],
            ], ['password' => 'mật khẩu mới'] + self::ATTRIBUTES);
            $account = $this->account($request);

            if (! Hash::check($input['current_password'], $account->password)) {
                throw new ApiException(422, 'validation_failed', 'Mật khẩu hiện tại không đúng.', ['current_password' => ['Mật khẩu hiện tại không đúng.']]);
            }
            $account->update(['password' => $input['password']]);

            return $this->success(message: 'Đã đổi mật khẩu. Các thiết bị khác đã bị đăng xuất.');
        });
    }

    /** Người dùng tự xóa tài khoản; hỏi lại mật khẩu vì không khôi phục được. */
    public function destroy(Request $request, AccountDeletion $deletion): JsonResponse
    {
        return $this->attempt('xóa tài khoản', function () use ($request, $deletion) {
            $input = $this->input($request, ['password' => ['required', 'string', 'max:100']], self::ATTRIBUTES);
            $account = $this->account($request);

            if (! Hash::check($input['password'], $account->password)) {
                throw new ApiException(422, 'validation_failed', 'Mật khẩu không đúng.', ['password' => ['Mật khẩu không đúng.']]);
            }
            $deletion->delete($account);

            return $this->success(message: 'Đã xóa tài khoản.');
        });
    }

    /** @return array{token: string, account: AccountResource} */
    private function session(AppAccount $account, ?string $device): array
    {
        $account->forceFill(['last_login_at' => now()])->saveQuietly();
        SystemLog::audit('auth.login', ['guard' => 'app', 'role' => $account->role, 'user_id' => $account->id]);

        return ['token' => $account->createToken($device ?: 'app', [$account->role])->plainTextToken, 'account' => new AccountResource($account)];
    }

    private static function dummyHash(): string
    {
        static $hash;

        return $hash ??= Hash::make('khong-co-tai-khoan');
    }
}
