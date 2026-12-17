<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Lần trả lời gần nhất của học viên với từng câu. Không ghi audit từng câu: chỉ là dữ liệu tự ôn, số lượng rất lớn. */
class QuestionProgress extends Model
{
    protected $table = 'question_progress';

    protected $fillable = ['student_id', 'question_number', 'is_correct', 'attempts'];

    protected function casts(): array
    {
        return ['is_correct' => 'boolean'];
    }
}
