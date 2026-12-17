<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Lỗi do app di động gửi lên. Bản thân là nhật ký nên không dùng Auditable. */
class AppClientLog extends Model
{
    protected $fillable = ['client_id', 'app_account_id', 'level', 'code', 'message', 'screen', 'action', 'request_id', 'platform', 'app_version', 'stack', 'occurred_at'];

    protected function casts(): array
    {
        return ['occurred_at' => 'datetime'];
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(AppAccount::class, 'app_account_id');
    }
}
