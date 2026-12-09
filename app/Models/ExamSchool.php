<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ExamSchool extends Model
{
    public $timestamps = false;

    protected $fillable = ['code', 'name', 'province', 'address', 'phone'];

    public function schedules(): HasMany
    {
        return $this->hasMany(ExamSchedule::class, 'exam_school_id');
    }
}
