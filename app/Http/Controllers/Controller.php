<?php

namespace App\Http\Controllers;

use App\Support\SystemLog;
use Closure;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Throwable;

abstract class Controller
{
    /**
     * try/catch chung cho các hàm xử lý web/admin.
     *
     * Lỗi nghiệp vụ (validation, 404, 403...) đi tiếp như cũ. Lỗi hệ thống được ghi chi tiết
     * vào storage/logs/error-*.log rồi trả về thông báo kèm mã tra cứu:
     * quay lại form khi gửi dữ liệu, lỗi 500 (trang hoặc JSON) khi chỉ xem hoặc client chờ JSON.
     *
     * @param  string  $action  việc đang làm, ghép vào thông báo lỗi và log
     * @param  string|null  $errorBag  túi lỗi mà form công khai hiển thị (lead, partner...); trang admin đọc session('system_error')
     */
    protected function tryAction(string $action, Closure $callback, ?string $errorBag = null): mixed
    {
        try {
            return $callback();
        } catch (Throwable $e) {
            if (SystemLog::isExpected($e)) {
                throw $e;
            }

            $requestId = SystemLog::exception($e, $action, ['controller' => static::class]);
            $message = "Không thể {$action} do lỗi hệ thống. Vui lòng thử lại sau. Mã tra cứu: {$requestId}.";
            $request = request();

            // Không quay lại form được: để trang lỗi 500 / JSON {"message"} hiện mã tra cứu.
            if ($request->expectsJson() || $request->isMethod('GET') || $request->isMethod('HEAD')) {
                throw new HttpException(500, $message, $e);
            }

            $response = back()->withInput($request->except(SystemLog::REDACTED));

            return $errorBag === null
                ? $response->with('system_error', $message)
                : $response->withErrors(['system' => $message], $errorBag);
        }
    }
}
