<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExamSchedule extends Model
{
    use Auditable;

    public $timestamps = false;

    protected $fillable = ['exam_school_id', 'date', 'license_classes'];

    public function school(): BelongsTo
    {
        return $this->belongsTo(ExamSchool::class, 'exam_school_id');
    }

    protected function casts(): array
    {
        return ['date' => 'date:Y-m-d', 'license_classes' => 'array'];
    }
}
