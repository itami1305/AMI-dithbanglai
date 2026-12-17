<?php

namespace App\Http\Controllers\Api\App;

use App\Http\Controllers\Api\ApiController;
use App\Http\Resources\App\NotificationResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationController extends ApiController
{
    public function index(Request $request): JsonResponse
    {
        return $this->attempt('tải thông báo', fn () => $this->paginated(
            $this->account($request)->notifications()->latest()->latest('id')->paginate(30),
            NotificationResource::class,
        ));
    }

    /** Đánh dấu đã đọc một thông báo (id) hoặc tất cả (không gửi id). */
    public function read(Request $request): JsonResponse
    {
        return $this->attempt('đánh dấu đã đọc', function () use ($request) {
            $input = $this->input($request, ['id' => ['nullable', 'integer']], ['id' => 'thông báo']);
            $unread = $this->account($request)->notifications()->whereNull('read_at')
                ->when($input['id'] ?? null, fn ($query, $id) => $query->whereKey($id))->get();
            $unread->each->update(['read_at' => now()]);

            return $this->success(['updated' => $unread->count()]);
        });
    }
}
