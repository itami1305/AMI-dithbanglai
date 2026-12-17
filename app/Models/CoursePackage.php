<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CoursePackage extends Model
{
    use Auditable;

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

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }
}
