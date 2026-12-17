<?php

namespace App\Http\Controllers\Admin\App;

use App\Models\AppClientLog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Nhật ký lỗi do app gửi về. */
class ClientLogController extends AppAdminController
{
    public function index(Request $request): View
    {
        return $this->tryAction('tải nhật ký lỗi app', function () use ($request) {
            $term = trim((string) $request->query('q', ''));

            return view('admin.app.logs', [
                'term' => $term,
                'logs' => AppClientLog::query()->with(['account.student:id,name', 'account.teacher:id,name'])
                    ->when($term !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                        ->where('code', 'like', "%{$term}%")->orWhere('message', 'like', "%{$term}%")->orWhere('screen', 'like', "%{$term}%")->orWhere('request_id', $term)))
                    ->latest('occurred_at')->paginate(30)->withQueryString(),
            ]);
        });
    }
}
