<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;

/** Bài thi thử. "questions" là số các câu của đề, "answers" là {số câu: vị trí đáp án đã chọn}. */
class MockExam extends Model
{
    use Auditable;

    protected $fillable = ['student_id', 'license_class_code', 'questions', 'answers', 'total', 'pass_score', 'score', 'critical_failed', 'passed', 'expires_at', 'submitted_at'];

    protected function casts(): array
    {
        return ['questions' => 'array', 'answers' => 'array', 'critical_failed' => 'boolean', 'passed' => 'boolean', 'expires_at' => 'datetime', 'submitted_at' => 'datetime'];
    }
}
