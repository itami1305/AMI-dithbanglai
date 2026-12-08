<?php

namespace App\Services;

use App\Exceptions\ApiException;
use App\Models\LicenseClass;
use App\Models\Question;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Bốc đề thi thử từ database theo cấu trúc của hạng bằng. */
class ExamGenerator
{
    public function __construct(private QuestionCatalog $catalog) {}

    /** @return Collection<int, Question> sắp theo chương như đề thật */
    public function generate(LicenseClass $class): Collection
    {
        $questions = $this->catalog->set($class->question_set_code)->questions()->get()->toBase();

        // Phần thường loại mọi câu điểm liệt, kể cả câu không phải điểm liệt của riêng hạng này.
        $critical = DB::table('question_set_question')->where('is_critical', true)->pluck('question_number')->flip();
        $normal = $questions->reject(fn (Question $question) => $critical->has($question->number));
        $picked = collect();

        foreach ($class->structure as $group) {
            $pool = $normal->whereIn('chapter_number', $group['chapters'])
                ->whereNotIn('number', $picked->pluck('number'));
            $picked = $picked->concat($this->pick($pool, $group['count'], implode(', ', $group['chapters']), $class));
        }

        $criticalPool = $questions->filter(fn (Question $question) => (bool) $question->pivot->is_critical);
        $picked = $picked->concat($this->pick($criticalPool, $class->critical_count, 'điểm liệt', $class));

        return $picked->shuffle()->sortBy('chapter_number')->values();
    }

    private function pick(Collection $pool, int $need, string $chapter, LicenseClass $class): Collection
    {
        if ($pool->count() < $need) {
            throw new ApiException(
                422,
                'exam_pool_insufficient',
                "Chương {$chapter} của hạng {$class->code} cần {$need} câu nhưng chỉ có {$pool->count()}.",
                ['chapter' => $chapter, 'need' => $need, 'have' => $pool->count()],
            );
        }

        return $pool->shuffle()->take($need);
    }
}
