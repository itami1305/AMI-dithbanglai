<?php

namespace App\Models;

use App\Enums\ExamEventStatus;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Kỳ thi của học viên AMI, khác ExamSchedule (lịch thi công khai trên website). */
class ExamEvent extends Model
{
    use Auditable;

    protected $fillable = ['exam_school_id', 'name', 'license_class_code', 'starts_at', 'location', 'status', 'status_note', 'created_by_teacher_id'];

    protected $attributes = ['status' => 'pending'];

    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'status' => ExamEventStatus::class];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(ExamSchool::class, 'exam_school_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(Teacher::class, 'created_by_teacher_id');
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(ExamRegistration::class);
    }
}
