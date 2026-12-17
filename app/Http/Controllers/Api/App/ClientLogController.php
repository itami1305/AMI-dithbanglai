<?php

namespace App\Http\Controllers\Api\App;

use App\Http\Controllers\Api\ApiController;
use App\Models\AppAccount;
use App\Models\AppClientLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/** Nhận log lỗi của app, kể cả khi chưa đăng nhập. Gửi lại cùng client_id không tạo bản trùng. */
class ClientLogController extends ApiController
{
    public function store(Request $request): JsonResponse
    {
        return $this->attempt('ghi nhận lỗi app', function () use ($request) {
            $input = $this->input($request, [
                'logs' => ['required', 'array', 'min:1', 'max:20'],
                'logs.*.client_id' => ['required', 'uuid'],
                'logs.*.level' => ['required', 'in:error,warning'],
                'logs.*.code' => ['required', 'string', 'max:60'],
                'logs.*.message' => ['required', 'string'],
                'logs.*.screen' => ['nullable', 'string', 'max:150'],
                'logs.*.action' => ['nullable', 'string', 'max:150'],
                'logs.*.request_id' => ['nullable', 'string', 'max:40'],
                'logs.*.platform' => ['nullable', 'string', 'max:60'],
                'logs.*.app_version' => ['nullable', 'string', 'max:20'],
                'logs.*.stack' => ['nullable', 'string'],
                'logs.*.occurred_at' => ['required', 'date'],
            ], ['logs' => 'danh sách lỗi']);
            $account = $request->user('sanctum');

            foreach ($input['logs'] as $log) {
                AppClientLog::query()->firstOrCreate(['client_id' => $log['client_id']], [
                    'app_account_id' => $account instanceof AppAccount ? $account->id : null,
                    'message' => Str::limit($this->mask($log['message']), 990),
                    'stack' => isset($log['stack']) ? Str::limit($this->mask($log['stack']), 8000) : null,
                    'occurred_at' => Carbon::parse($log['occurred_at'])->setTimezone(config('app.timezone')),
                ] + $log);
            }

            return $this->success(['received' => count($input['logs'])]);
        });
    }

    /** Che số điện thoại, CCCD lỡ nằm trong nội dung lỗi. */
    private function mask(string $text): string
    {
        return (string) preg_replace('/(?<!\d)(?:\+?84|0)\d{8,11}(?!\d)/', '[số đã ẩn]', $text);
    }
}
