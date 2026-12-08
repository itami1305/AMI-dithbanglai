<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ExamSchedule extends Model
{
    public $timestamps = false;

    protected $fillable = ['date', 'province', 'center', 'address', 'license_classes'];

    protected function casts(): array
    {
        return ['date' => 'date:Y-m-d', 'license_classes' => 'array'];
    }
}
