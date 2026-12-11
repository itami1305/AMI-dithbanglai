<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Course extends Model
{
    use Auditable;

    public $timestamps = false;

    protected $fillable = [
        'slug', 'code', 'name', 'title', 'kicker', 'icon', 'featured', 'button_label',
        'description', 'seo_description', 'price_note', 'features', 'sort_order', 'is_active',
    ];

    protected function casts(): array
    {
        return ['features' => 'array', 'featured' => 'boolean', 'is_active' => 'boolean'];
    }

    /** Chỉ các gói đang bật, theo thứ tự hiển thị. */
    public function packages(): HasMany
    {
        return $this->hasMany(CoursePackage::class)->where('is_active', true)->orderBy('sort_order');
    }
}
