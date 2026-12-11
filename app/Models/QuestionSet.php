<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class QuestionSet extends Model
{
    use Auditable;

    public $timestamps = false;

    protected $fillable = ['code', 'name', 'short_label', 'sort_order'];

    public function questions(): BelongsToMany
    {
        return $this->belongsToMany(Question::class, 'question_set_question', 'question_set_id', 'question_number')
            ->withPivot('is_critical');
    }
}
