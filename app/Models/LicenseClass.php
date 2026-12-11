<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;

class LicenseClass extends Model
{
    use Auditable;

    public $timestamps = false;

    protected $fillable = [
        'code', 'name', 'description', 'question_set_code', 'total', 'minutes',
        'pass_score', 'critical_count', 'structure', 'sort_order', 'is_active',
    ];

    protected function casts(): array
    {
        return ['structure' => 'array', 'is_active' => 'boolean'];
    }
}
