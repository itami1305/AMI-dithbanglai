<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExamRegistration extends Model
{
    use Auditable;

    /** Các phần thi, theo thứ tự hiển thị. Kết quả từng phần: passed | failed | chưa có. */
    public const PARTS = ['theory' => 'Lý thuyết', 'yard' => 'Sa hình', 'road' => 'Đường trường'];

    public const RESULTS = ['passed' => 'Đỗ', 'failed' => 'Trượt'];

    protected $fillable = ['exam_event_id', 'student_id', 'override_reason', 'results', 'last_reminder_days'];

    protected function casts(): array
    {
        return ['results' => 'array'];
    }

    /** passed khi đỗ mọi phần, failed khi trượt một phần, còn lại là waiting. */
    public function outcome(): string
    {
        $results = array_intersect_key($this->results ?? [], self::PARTS);

        return match (true) {
            in_array('failed', $results, true) => 'failed',
            count(array_keys($results, 'passed', true)) === count(self::PARTS) => 'passed',
            default => 'waiting',
        };
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(ExamEvent::class, 'exam_event_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}
