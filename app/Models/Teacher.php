<?php

namespace App\Models;

use App\Enums\TeacherPosition;
use App\Enums\TeacherStatus;
use App\Models\Concerns\Auditable;
use Database\Factories\TeacherFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Teacher extends Model
{
    /** @use HasFactory<TeacherFactory> */
    use Auditable, HasFactory;

    protected $fillable = ['exam_school_id', 'position', 'name', 'phone', 'email', 'license_classes', 'vehicle_plate', 'vehicle_type', 'training_ground', 'teaching_permit_no', 'teaching_permit_expires_on', 'status', 'status_note', 'approved_at', 'approved_by_admin_id', 'reviewed_by_teacher_id'];

    protected $attributes = ['status' => 'pending', 'position' => 'instructor'];

    protected function casts(): array
    {
        return ['license_classes' => 'array', 'status' => TeacherStatus::class, 'position' => TeacherPosition::class, 'approved_at' => 'datetime', 'teaching_permit_expires_on' => 'date'];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(ExamSchool::class, 'exam_school_id');
    }

    public function account(): HasOne
    {
        return $this->hasOne(AppAccount::class);
    }

    public function sessions(): HasMany
    {
        return $this->hasMany(TrainingSession::class);
    }

    /** Ca mẫu hằng tuần, theo thứ rồi giờ. */
    public function sessionTemplates(): HasMany
    {
        return $this->hasMany(SessionTemplate::class)->orderBy('weekday')->orderBy('start');
    }

    public function daysOff(): HasMany
    {
        return $this->hasMany(TeacherDayOff::class)->orderBy('day');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(SessionReview::class);
    }

    public function isManager(): bool
    {
        return $this->position === TeacherPosition::Manager;
    }

    public function isApproved(): bool
    {
        return $this->status === TeacherStatus::Approved;
    }
}
