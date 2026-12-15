<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Database\Factories\TipFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * An exam tip card on /meo-thi. The content is HTML from the admin editor, cleaned by SafeHtml before saving.
 */
class Tip extends Model
{
    /** @use HasFactory<TipFactory> */
    use Auditable, HasFactory;

    protected $fillable = ['title', 'content', 'sort_order', 'is_active'];

    protected function casts(): array
    {
        return ['sort_order' => 'integer', 'is_active' => 'boolean'];
    }

    /**
     * @param  Builder<Tip>  $query
     */
    public function scopeOrdered(Builder $query): void
    {
        $query->orderBy('sort_order')->orderBy('id');
    }

    /**
     * Active tips in display order.
     *
     * @param  Builder<Tip>  $query
     */
    public function scopeShown(Builder $query): void
    {
        $query->ordered()->where('is_active', true);
    }
}
