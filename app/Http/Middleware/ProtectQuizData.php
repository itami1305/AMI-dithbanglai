<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Chặn gọi từ trang web khác, không cho lưu cache và không cho công cụ tìm kiếm lập chỉ mục. */
class ProtectQuizData
{
    public function handle(Request $request, Closure $next): Response
    {
        // Mở thẳng URL trên thanh địa chỉ ("document") hoặc gọi từ tên miền khác đều bị chặn.
        abort_if(
            $request->headers->get('Sec-Fetch-Site') === 'cross-site'
                || $request->headers->get('Sec-Fetch-Dest') === 'document',
            403,
        );

        $response = $next($request);
        $response->headers->set('Cache-Control', 'no-store, private');
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        $response->headers->set('Cross-Origin-Resource-Policy', 'same-origin');

        return $response;
    }
}
