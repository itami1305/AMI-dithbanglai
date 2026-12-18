<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Học viên trong một buổi chạy chip hoặc đợt thi tốt nghiệp; result theo SchoolEventKind::results(). */
class SchoolEventStudent extends Model
{
    use Auditable;

    protected $fillable = ['school_event_id', 'student_id', 'result', 'edit_reason'];

    public function event(): BelongsTo
    {
        return $this->belongsTo(SchoolEvent::class, 'school_event_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}
