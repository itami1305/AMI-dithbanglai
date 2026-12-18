<?php

namespace App\Models;

use App\Enums\TrainingProgram;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Ghi danh của học viên vào khóa của một trường.
 *
 * requirements: bản chụp định mức lúc ghi danh, danh sách {key, label, unit, law, target, ratio}; law là mức luật, target là mức của trường.
 * official: số liệu chính thức của trường, chỉ tiêu → giá trị.
 */
class Enrollment extends Model
{
    use Auditable;

    public const STATUSES = ['studying' => 'Đang học', 'paused' => 'Bảo lưu', 'completed' => 'Hoàn thành khóa', 'stopped' => 'Ngừng học'];

    protected $fillable = ['student_id', 'exam_school_id', 'license_class_code', 'program', 'training_rule_set_id', 'requirements', 'official', 'official_checked_on', 'official_source', 'rule_move_reason', 'training_course_id', 'training_group_id', 'course_code', 'status', 'session_quota', 'completed_at'];

    protected static function booted(): void
    {
        // Lớp thuộc về khóa, đổi khóa thì rời lớp cũ.
        static::updating(function (Enrollment $enrollment): void {
            if ($enrollment->isDirty('training_course_id') && ! $enrollment->isDirty('training_group_id')) {
                $enrollment->training_group_id = null;
            }
        });
    }

    protected function casts(): array
    {
        return ['program' => TrainingProgram::class, 'requirements' => 'array', 'official' => 'array', 'official_checked_on' => 'date', 'completed_at' => 'date'];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function trainingCourse(): BelongsTo
    {
        return $this->belongsTo(TrainingCourse::class);
    }

    public function trainingGroup(): BelongsTo
    {
        return $this->belongsTo(TrainingGroup::class);
    }

    public function ruleSet(): BelongsTo
    {
        return $this->belongsTo(TrainingRuleSet::class, 'training_rule_set_id');
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(ExamSchool::class, 'exam_school_id');
    }
}
