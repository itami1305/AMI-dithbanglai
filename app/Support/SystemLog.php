<?php

namespace App\Support;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/**
 * Nhật ký hệ thống: thao tác (đăng nhập, thay đổi dữ liệu) vào storage/logs/audit-*.log,
 * lỗi ngoại lệ chi tiết vào storage/logs/error-*.log. Mỗi dòng đều có request_id để đối chiếu.
 */
class SystemLog
{
    /** Trường không bao giờ ghi giá trị ra log. */
    public const REDACTED = ['password', 'password_confirmation', 'current_password', 'remember_token', 'token', '_token', 'idempotency_key', 'api_key'];

    /** Trường chỉ ghi 3 ký tự cuối (số điện thoại, CCCD của khách). */
    public const MASKED = ['phone', 'phone_normalized', 'id_number'];

    /** Độ dài tối đa của một giá trị chuỗi trong log. */
    private const MAX_STRING = 500;

    /**
     * Ngoại lệ thuộc luồng xử lý bình thường (sai dữ liệu nhập, 404, chưa đăng nhập...), không phải lỗi hệ thống.
     */
    public static function isExpected(Throwable $e): bool
    {
        return $e instanceof ValidationException
            || $e instanceof HttpExceptionInterface
            || $e instanceof HttpResponseException
            || $e instanceof ModelNotFoundException
            || $e instanceof AuthenticationException
            || $e instanceof AuthorizationException;
    }

    /**
     * Ghi một thao tác vào nhật ký audit.
     *
     * @param  array<string, mixed>  $context
     */
    public static function audit(string $event, array $context = [], string $level = 'info'): void
    {
        self::write(config('logging.audit_channel'), $level, $event, $context + self::requestContext());
    }

    /**
     * Ghi lỗi ngoại lệ chi tiết (lớp, thông báo, file:dòng, chuỗi lỗi gốc, stack trace, request) và trả về mã tra cứu.
     *
     * @param  array<string, mixed>  $context
     */
    public static function exception(Throwable $e, string $action = 'xử lý yêu cầu', array $context = []): string
    {
        $requestId = self::requestId();

        self::write(config('logging.error_channel'), 'error', "Lỗi khi {$action}: ".$e->getMessage(), $context + [
            'exception' => $e::class,
            'message' => $e->getMessage(),
            'code' => $e->getCode(),
            'file' => $e->getFile().':'.$e->getLine(),
            'previous' => self::previous($e),
            'trace' => $e->getTraceAsString(),
        ] + self::collect('input', fn (): array => ['input' => self::input()]) + self::requestContext());

        return $requestId;
    }

    /**
     * Mã tra cứu dùng chung cho cả request: hiện cho người dùng và ghi kèm mọi dòng log.
     */
    public static function requestId(): string
    {
        if (! app()->bound('request')) {
            return (string) Str::ulid();
        }

        $attributes = request()->attributes;
        if (! $attributes->has('request_id')) {
            $attributes->set('request_id', (string) Str::ulid());
        }

        return $attributes->get('request_id');
    }

    /**
     * Ẩn mật khẩu/token, che số điện thoại, cắt chuỗi dài.
     *
     * @param  array<array-key, mixed>  $values
     * @return array<array-key, mixed>
     */
    public static function sanitize(array $values): array
    {
        foreach ($values as $key => $value) {
            $name = is_string($key) ? strtolower($key) : '';
            $values[$key] = match (true) {
                in_array($name, self::REDACTED, true) => $value === null ? null : '[ẩn]',
                in_array($name, self::MASKED, true) && is_scalar($value) => self::mask((string) $value),
                is_array($value) => self::sanitize($value),
                $value instanceof UploadedFile => 'file:'.$value->getClientOriginalName().' ('.$value->getSize().' bytes)',
                $value instanceof \BackedEnum => $value->value,
                $value instanceof \DateTimeInterface => $value->format('Y-m-d H:i:s'),
                is_string($value) => Str::limit($value, self::MAX_STRING),
                is_object($value) && ! method_exists($value, '__toString') => $value::class,
                default => $value,
            };
        }

        return $values;
    }

    /**
     * Người đang thao tác: tài khoản quản trị, "console" khi chạy lệnh artisan, hoặc "guest".
     */
    public static function actor(): string
    {
        // Tuyến qua auth:teacher: giáo viên là người thao tác, kể cả khi trình duyệt đang đăng nhập cả trang admin.
        if (Auth::getDefaultDriver() === 'teacher' && Auth::guard('teacher')->hasUser()) {
            return 'teacher#'.Auth::guard('teacher')->id();
        }

        $admin = Auth::guard('admin')->user();
        if ($admin) {
            return "admin#{$admin->getAuthIdentifier()} {$admin->email}";
        }

        // hasUser(): chỉ đọc tài khoản đã xác thực, không truy vấn token lại khi đang ghi lỗi.
        // Guard này do gói laravel/sanctum tự đăng ký, có thể chưa có khi chạy migrate lúc deploy.
        if (config('auth.guards.sanctum') !== null) {
            $guard = Auth::guard('sanctum');
            if ($guard->hasUser()) {
                return $guard->user()->role.'#'.$guard->id();
            }
        }

        return app()->runningInConsole() && ! app()->runningUnitTests() ? 'console' : 'guest';
    }

    /**
     * @return array<string, mixed>
     */
    private static function requestContext(): array
    {
        $context = ['request_id' => self::requestId()] + self::collect('actor', fn (): array => ['actor' => self::actor()]);

        $hasHttpRequest = app()->bound('request') && (! app()->runningInConsole() || app()->runningUnitTests());
        if ($hasHttpRequest) {
            $context += self::collect('request', function (): array {
                $request = request();

                return [
                    'method' => $request->method(),
                    'url' => $request->fullUrl(),
                    'route' => $request->route()?->getName(),
                    'ip' => $request->ip(),
                    'user_agent' => Str::limit((string) $request->userAgent(), 200),
                ];
            });
        }

        return $context;
    }

    /**
     * Lấy một phần thông tin kèm log; không lấy được thì ghi lý do vào "<tên>_failure" thay vì ném lỗi ra nghiệp vụ.
     *
     * @param  \Closure(): array<string, mixed>  $callback
     * @return array<string, mixed>
     */
    private static function collect(string $name, \Closure $callback): array
    {
        try {
            return $callback();
        } catch (Throwable $e) {
            return ["{$name}_failure" => $e::class.': '.$e->getMessage()];
        }
    }

    /**
     * @return array<string, mixed>
     */
    private static function input(): array
    {
        if (! app()->bound('request')) {
            return [];
        }

        return self::sanitize(Arr::except(request()->all(), ['_method']) + request()->allFiles());
    }

    /**
     * @return list<string>
     */
    private static function previous(Throwable $e): array
    {
        $chain = [];
        while (($e = $e->getPrevious()) && count($chain) < 5) {
            $chain[] = $e::class.': '.$e->getMessage().' @ '.$e->getFile().':'.$e->getLine();
        }

        return $chain;
    }

    private static function mask(string $value): string
    {
        return strlen($value) <= 3 ? '***' : str_repeat('*', strlen($value) - 3).substr($value, -3);
    }

    /**
     * Ghi log không bao giờ được làm hỏng request: lỗi khi ghi file thì chuyển sang kênh mặc định.
     *
     * @param  array<string, mixed>  $context
     */
    private static function write(?string $channel, string $level, string $message, array $context): void
    {
        try {
            Log::channel($channel)->log($level, $message, $context);
        } catch (Throwable $e) {
            try {
                Log::log($level, $message, $context + ['log_failure' => $e->getMessage()]);
            } catch (Throwable) {
                // Không còn kênh nào ghi được; bỏ qua để không chặn nghiệp vụ.
            }
        }
    }
}
