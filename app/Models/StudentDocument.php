<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentDocument extends Model
{
    use Auditable;

    public const DISK = 'local';

    public const TYPES = ['id_card' => 'CCCD / CMND', 'photo' => 'Ảnh 3×4', 'health' => 'Giấy khám sức khỏe', 'license' => 'GPLX hiện có (nâng hạng)'];

    public const STATUSES = ['pending' => 'Chờ xác nhận', 'approved' => 'Đã nộp', 'rejected' => 'Cần nộp lại'];

    protected $fillable = ['student_id', 'type', 'file', 'status', 'review_note', 'expires_at'];

    protected function casts(): array
    {
        return ['expires_at' => 'date'];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}
