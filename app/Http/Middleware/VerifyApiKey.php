<?php

namespace App\Http\Middleware;

use App\Exceptions\ApiException;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifyApiKey
{
    public function handle(Request $request, Closure $next): Response
    {
        $key = (string) config('api.key');

        // Chưa đặt khóa thì đóng API, không mở cho tất cả.
        if ($key === '') {
            throw new ApiException(503, 'api_key_not_configured', 'Máy chủ chưa cấu hình API_KEY.');
        }

        if (! hash_equals($key, (string) $request->bearerToken())) {
            throw new ApiException(401, 'invalid_api_key', 'Khóa API thiếu hoặc không đúng.');
        }

        return $next($request);
    }
}
