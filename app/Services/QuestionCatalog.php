<?php

namespace App\Services;

use App\Exceptions\ApiException;
use App\Models\Chapter;
use App\Models\Question;
use App\Models\QuestionSet;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Đọc bộ đề và câu hỏi từ database cho API. */
class QuestionCatalog
{
    public function set(string $code): QuestionSet
    {
        return QuestionSet::where('code', $code)->first()
            ?? throw new ApiException(404, 'question_set_not_found', "Không có bộ đề \"{$code}\".", ['code' => $code]);
    }

    public function find(int $number): Question
    {
        return Question::with(['chapter', 'sets'])->find($number)
            ?? throw new ApiException(
                404,
                'question_not_found',
                "Không tìm thấy câu hỏi số {$number}. Số câu hợp lệ từ 1 đến ".(int) Question::max('number').'.',
                ['number' => $number],
            );
    }

    /** Câu trong bộ đề theo bộ lọc, sắp theo số câu. */
    public function inSet(QuestionSet $set, ?int $chapter, bool $criticalOnly): BelongsToMany
    {
        return $set->questions()
            ->when($chapter, fn ($query) => $query->where('questions.chapter_number', $chapter))
            ->when($criticalOnly, fn ($query) => $query->where('question_set_question.is_critical', true))
            ->orderBy('questions.number');
    }

    public function navigation(QuestionSet $set, int $number, ?int $chapter, bool $criticalOnly): array
    {
        $items = $this->inSet($set, $chapter, $criticalOnly)->get(['questions.number', 'questions.slug']);
        $position = $items->search(fn (Question $question) => $question->number === $number);

        if ($position === false) {
            throw new ApiException(404, 'question_not_in_set', "Câu {$number} không thuộc bộ đề {$set->code} hoặc bộ lọc đang chọn.", [
                'number' => $number,
                'set' => $set->code,
            ]);
        }

        $link = fn (?Question $question) => $question ? ['number' => $question->number, 'slug' => $question->slug] : null;

        return [
            'position' => $position + 1,
            'total' => $items->count(),
            'previous' => $link($items->get($position - 1)),
            'next' => $link($items->get($position + 1)),
        ];
    }

    public function setSummaries(int $perPage): Collection
    {
        $names = Chapter::orderBy('number')->pluck('name', 'number');
        $counts = DB::table('question_set_question')
            ->join('questions', 'questions.number', '=', 'question_set_question.question_number')
            ->groupBy('question_set_id', 'chapter_number')
            ->orderBy('chapter_number')
            ->selectRaw('question_set_id, chapter_number, count(*) as total, sum(is_critical) as critical')
            ->get()
            ->groupBy('question_set_id');

        return QuestionSet::orderBy('sort_order')->get()->map(function (QuestionSet $set) use ($names, $counts, $perPage) {
            $rows = $counts->get($set->id, collect());
            $total = (int) $rows->sum('total');

            return [
                'code' => $set->code,
                'name' => $set->name,
                'short_label' => $set->short_label,
                'total' => $total,
                'critical_total' => (int) $rows->sum('critical'),
                'total_pages' => (int) ceil($total / $perPage),
                'chapters' => $rows->map(fn ($row) => [
                    'number' => (int) $row->chapter_number,
                    'name' => $names[$row->chapter_number],
                    'count' => (int) $row->total,
                ])->values(),
            ];
        });
    }

    /** is_critical tính theo bộ ô tô (câu điểm liệt ở bất kỳ bộ nào đều nằm trong đó). */
    public function sitemapIndex(): Collection
    {
        $critical = DB::table('question_set_question')->where('is_critical', true)->pluck('question_number')->flip();

        return Question::orderBy('number')->get(['number', 'slug', 'updated_at'])->map(fn (Question $question) => [
            'number' => $question->number,
            'slug' => $question->slug,
            'is_critical' => $critical->has($question->number),
            'updated_at' => $question->updated_at?->toIso8601String(),
        ]);
    }
}
