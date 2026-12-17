<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Một đợt trong lịch đóng học phí. */
class StudentInstallment extends Model
{
    use Auditable;

    protected $fillable = ['student_id', 'name', 'amount', 'due_date'];

    protected function casts(): array
    {
        return ['amount' => 'integer', 'due_date' => 'date'];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}
