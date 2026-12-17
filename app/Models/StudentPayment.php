<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Khoản đã thu. Ghi nhầm thì thêm bút toán điều chỉnh (số âm), không sửa hay xóa. */
class StudentPayment extends Model
{
    use Auditable;

    public const METHODS = ['cash' => 'Tiền mặt', 'transfer' => 'Chuyển khoản', 'adjustment' => 'Điều chỉnh'];

    protected $fillable = ['student_id', 'amount', 'paid_at', 'method', 'note'];

    protected function casts(): array
    {
        return ['amount' => 'integer', 'paid_at' => 'date'];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}
