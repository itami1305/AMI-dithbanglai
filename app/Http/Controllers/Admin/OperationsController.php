<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Question;
use App\Models\QuestionSet;
use App\Support\SystemLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OperationsController extends Controller
{
    public function questions(Request $request): View
    {
        return $this->tryAction('tải danh sách câu hỏi', function () use ($request) {
            $search = trim((string) $request->query('q', ''));
            $questions = Question::query()->with('chapter')->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('text', 'like', '%'.$search.'%');
                    if (ctype_digit($search)) {
                        $query->orWhere('number', (int) $search);
                    }
                });
            })->orderBy('number')->paginate(30)->withQueryString();

            return view('admin.operations.questions', compact('questions', 'search'));
        });
    }

    public function editQuestion(Question $question): View
    {
        return $this->tryAction('mở câu hỏi để sửa', function () use ($question) {
            return view('admin.operations.question-form', [
                'question' => $question->load('sets'),
                'sets' => QuestionSet::orderBy('sort_order')->get(),
            ]);
        });
    }

    public function updateQuestion(Request $request, Question $question): RedirectResponse
    {
        return $this->tryAction('lưu câu hỏi', function () use ($request, $question) {
            $data = $request->validate([
                'chapter_number' => ['required', 'integer', 'exists:chapters,number'],
                'slug' => ['required', 'string', 'max:200', Rule::unique('questions', 'slug')->ignore($question->number, 'number')],
                'text' => ['required', 'string'],
                'options' => ['required', 'array', 'min:2', 'max:6'],
                'options.*' => ['required', 'string'],
                'correct_index' => ['required', 'integer', 'min:0', 'lt:'.count($request->input('options', []))],
                'tip' => ['nullable', 'string'],
                'explanation' => ['nullable', 'string'],
                'explanation_status' => ['nullable', Rule::in(['draft', 'reviewed', 'approved'])],
                'sets' => ['required', 'array', 'min:1'],
                'sets.*' => ['required', 'integer', 'distinct', 'exists:question_sets,id'],
                'critical_sets' => ['sometimes', 'array'],
                'critical_sets.*' => ['integer', 'distinct', 'exists:question_sets,id'],
            ]);

            $selected = array_map('intval', $data['sets']);
            $critical = array_map('intval', $data['critical_sets'] ?? []);
            if (array_diff($critical, $selected)) {
                return back()->withErrors(['critical_sets' => 'Bộ đề điểm liệt phải thuộc bộ đề đã chọn.'])->withInput();
            }

            unset($data['sets'], $data['critical_sets']);
            DB::transaction(function () use ($question, $data, $selected, $critical) {
                $question->update($data);
                $synced = $question->sets()->sync(collect($selected)->mapWithKeys(fn ($id) => [$id => ['is_critical' => in_array($id, $critical, true)]])->all());
                if ($synced['attached'] || $synced['detached'] || $synced['updated']) {
                    SystemLog::audit('data.synced', ['model' => 'Question', 'id' => $question->getKey(), 'relation' => 'sets', 'critical_sets' => $critical] + $synced);
                }
            });

            return redirect()->route('admin.questions.edit', $question)->with('status', 'Đã lưu câu hỏi.');
        });
    }
}
