<?php

namespace App\Http\Controllers;

use App\Services\CriticalQuestions;

class CriticalQuestionController extends Controller
{
    public function __construct(private CriticalQuestions $questions) {}

    public function index()
    {
        return $this->tryAction('tải danh sách câu điểm liệt', function () {
            return view('pages.critical.index', [
                'groups' => collect($this->questions->all())->groupBy('chapter'),
                'chapters' => config('quiz.chapters'),
                'total' => count($this->questions->all()),
            ]);
        });
    }

    public function show(string $slug)
    {
        return $this->tryAction('tải câu điểm liệt', function () use ($slug) {
            $all = $this->questions->all();
            $id = (int) substr($slug, 4);
            $question = $all[$id] ?? abort(404);

            if ($slug !== $question['slug']) {
                return redirect()->route('critical.show', $question['slug'], 301);
            }

            $ids = array_keys($all);
            $position = array_search($id, $ids, true);

            return view('pages.critical.show', [
                'question' => $question,
                'position' => $position + 1,
                'total' => count($ids),
                'previous' => $position > 0 ? $all[$ids[$position - 1]] : null,
                'next' => $position < count($ids) - 1 ? $all[$ids[$position + 1]] : null,
                // hidden | draft | approved
                'explanationMode' => config('quiz.critical_explanations'),
            ]);
        });
    }
}
