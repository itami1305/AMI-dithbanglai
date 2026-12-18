<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;

/** Ngày nghỉ của giáo viên: không khai được ca mới trong ngày này. */
class TeacherDayOff extends Model
{
    use Auditable;

    protected $table = 'teacher_days_off';

    protected $fillable = ['teacher_id', 'day', 'reason'];

    protected function casts(): array
    {
        return ['day' => 'date'];
    }
}
