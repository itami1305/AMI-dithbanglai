<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Khoản học viên phải đóng. */
class StudentCharge extends Model
{
    use Auditable;

    protected $fillable = ['student_id', 'course_package_id', 'name', 'amount'];

    protected function casts(): array
    {
        return ['amount' => 'integer'];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /** Gói đã bán; null khi là giá thỏa thuận hoặc khoản thêm tay. */
    public function package(): BelongsTo
    {
        return $this->belongsTo(CoursePackage::class, 'course_package_id');
    }
}
