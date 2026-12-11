<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/** Khóa chính là số câu chính thức (1–600), không phải ID tự tăng. */
class Question extends Model
{
    use Auditable;

    public $incrementing = false;

    protected $primaryKey = 'number';

    protected $fillable = [
        'number', 'chapter_number', 'slug', 'text', 'options', 'correct_index',
        'image', 'tip', 'explanation', 'explanation_status',
    ];

    protected function casts(): array
    {
        return ['options' => 'array', 'number' => 'integer', 'chapter_number' => 'integer', 'correct_index' => 'integer'];
    }

    public function chapter(): BelongsTo
    {
        return $this->belongsTo(Chapter::class, 'chapter_number', 'number');
    }

    public function sets(): BelongsToMany
    {
        return $this->belongsToMany(QuestionSet::class, 'question_set_question', 'question_number', 'question_set_id')
            ->withPivot('is_critical')
            ->orderBy('sort_order');
    }
}
