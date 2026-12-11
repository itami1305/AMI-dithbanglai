<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LeadActivity extends Model
{
    use Auditable;

    public const UPDATED_AT = null;

    public const TYPES = [
        'created' => 'Tạo lead',
        'note' => 'Ghi chú tiến trình',
        'status' => 'Đổi trạng thái',
        'assignment' => 'Phân công',
        'appointment' => 'Lịch hẹn',
        'contact' => 'Cập nhật liên hệ',
        'converted' => 'Chuyển hồ sơ',
    ];

    protected $fillable = ['type', 'body', 'admin_user_id'];

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(AdminUser::class, 'admin_user_id');
    }

    public function label(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
    }
}
