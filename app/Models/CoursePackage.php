<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CoursePackage extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'course_id', 'code', 'name', 'description', 'featured', 'theme', 'amount',
        'original_amount', 'unit', 'benefit_groups', 'sort_order', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'benefit_groups' => 'array',
            'featured' => 'boolean',
            'is_active' => 'boolean',
            'amount' => 'integer',
            'original_amount' => 'integer',
        ];
    }
}
