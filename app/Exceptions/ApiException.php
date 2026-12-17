<?php

namespace App\Exceptions;

use App\Support\SystemLog;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use PDOException;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;

/** Mọi lỗi của /v1/* đều được đổi về lớp này: mã cố định, thông báo cụ thể, có request_id. */
class ApiException extends RuntimeException
{
    /** Mã lỗi MySQL khi không kết nối được: từ chối đăng nhập, không có database, mất máy chủ. */
    private const CONNECTION_ERRORS = [1044, 1045, 1049, 1130, 2002, 2003, 2006, 2013];

    public function __construct(
        public readonly int $status,
        public readonly string $errorCode,
        string $message,
        public readonly array $details = [],
        public readonly array $headers = [],
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, 0, $previous);
    }

    public static function from(Throwable $e, string $action = 'xử lý yêu cầu'): self
    {
        return match (true) {
            $e instanceof self => $e,
            $e instanceof ValidationException => new self(
                422,
                'validation_failed',
                'Không thể '.$action.': '.implode(' ', $e->validator->errors()->all()),
                $e->errors(),
                previous: $e,
            ),
            $e instanceof ThrottleRequestsException => new self(
                429,
                'rate_limited',
                'Gọi quá nhiều, thử lại sau '.($e->getHeaders()['Retry-After'] ?? 60).' giây.',
                headers: $e->getHeaders(),
                previous: $e,
            ),
            $e instanceof AuthenticationException => new self(401, 'unauthenticated', 'Phiên đăng nhập đã hết hạn. Vui lòng đăng nhập lại.', previous: $e),
            $e instanceof AuthorizationException => new self(403, 'forbidden', 'Bạn không có quyền '.$action.'.', previous: $e),
            $e instanceof ModelNotFoundException, $e->getPrevious() instanceof ModelNotFoundException => new self(404, 'not_found', 'Không tìm thấy dữ liệu khi '.$action.'.', previous: $e),
            $e instanceof NotFoundHttpException => new self(
                404,
                'route_not_found',
                'Không có endpoint '.request()->method().' /'.request()->path().'.',
                previous: $e,
            ),
            $e instanceof MethodNotAllowedHttpException => new self(
                405,
                'method_not_allowed',
                'Endpoint /'.request()->path().' không nhận phương thức '.request()->method().'.',
                headers: $e->getHeaders(),
                previous: $e,
            ),
            $e instanceof PDOException => self::database($e, $action),
            $e instanceof HttpExceptionInterface && $e->getStatusCode() < 500 => new self(
                $e->getStatusCode(),
                $e->getStatusCode() === 403 ? 'forbidden' : 'request_rejected',
                'Máy chủ từ chối '.$action.' (mã '.$e->getStatusCode().').',
                headers: $e->getHeaders(),
                previous: $e,
            ),
            default => new self(
                500,
                'internal_error',
                'Máy chủ dữ liệu gặp lỗi khi '.$action.'. Mã tra cứu: '.self::requestId().'.',
                previous: $e,
            ),
        };
    }

    private static function database(PDOException $e, string $action): self
    {
        // QueryException bọc PDOException gốc; mã lỗi MySQL nằm ở errorInfo[1].
        $source = $e->getPrevious() instanceof PDOException ? $e->getPrevious() : $e;
        $driverCode = (int) ($source->errorInfo[1] ?? $source->getCode());

        if (in_array($driverCode, self::CONNECTION_ERRORS, true)) {
            return new self(503, 'database_unavailable', 'Không kết nối được cơ sở dữ liệu khi '.$action.', thử lại sau.', previous: $e);
        }

        return new self(
            500,
            'database_error',
            'Truy vấn cơ sở dữ liệu lỗi khi '.$action.'. Mã tra cứu: '.self::requestId().'.',
            previous: $e,
        );
    }

    public static function requestId(): string
    {
        $attributes = request()->attributes;

        if (! $attributes->has('request_id')) {
            $attributes->set('request_id', (string) Str::ulid());
        }

        return $attributes->get('request_id');
    }

    /** Ghi log kèm request_id. Không ghi nội dung gửi lên vì có số điện thoại. */
    public function report(): void
    {
        $level = match (true) {
            $this->status >= 500 => 'error',
            $this->status === 401 => 'warning',
            default => 'info',
        };

        Log::log($level, $this->getMessage(), [
            'request_id' => self::requestId(),
            'endpoint' => request()->method().' /'.request()->path(),
            'status' => $this->status,
            'code' => $this->errorCode,
            'exception' => $this->getPrevious(),
        ]);

        if ($this->status >= 500) {
            SystemLog::exception($this->getPrevious() ?? $this, 'xử lý API /'.request()->path(), ['code' => $this->errorCode, 'status' => $this->status]);
        }
    }

    public function toResponse(): JsonResponse
    {
        return response()->json([
            'error' => [
                'code' => $this->errorCode,
                'message' => $this->getMessage(),
                'details' => (object) $this->details,
                'request_id' => self::requestId(),
            ],
        ], $this->status, $this->headers, JSON_UNESCAPED_UNICODE);
    }
}
