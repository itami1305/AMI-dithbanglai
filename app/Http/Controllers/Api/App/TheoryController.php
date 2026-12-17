<?php

namespace App\Http\Controllers\Api\App;

use App\Http\Controllers\Api\ApiController;
use App\Http\Resources\App\MockExamResource;
use App\Http\Resources\App\QuestionResource;
use App\Models\MockExam;
use App\Services\App\TheoryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TheoryController extends ApiController
{
    public function __construct(private TheoryService $theory) {}

    public function overview(Request $request): JsonResponse
    {
        return $this->attempt('tải phần ôn tập', fn () => $this->success($this->theory->overview($this->student($request))));
    }

    public function questions(Request $request): JsonResponse
    {
        return $this->attempt('tải câu hỏi', function () use ($request) {
            $input = $this->input($request, [
                'filter' => ['nullable', Rule::in(TheoryService::FILTERS)],
                'chapter' => ['nullable', 'integer', 'min:1'],
                'after' => ['nullable', 'integer', 'min:0'],
            ], ['filter' => 'bộ lọc', 'chapter' => 'chương', 'after' => 'vị trí']);
            $query = $this->theory->questions($this->student($request), $input['filter'] ?? 'all', isset($input['chapter']) ? (int) $input['chapter'] : null);

            // Phân trang theo số câu: danh sách "chưa làm"/"sai" đổi liên tục nên phân trang theo số trang sẽ sót câu.
            return $this->success(
                QuestionResource::collection((clone $query)->where('questions.number', '>', (int) ($input['after'] ?? 0))->limit(20)->get()),
                meta: ['total' => $query->count()],
            );
        });
    }

    public function answer(Request $request): JsonResponse
    {
        return $this->attempt('chấm câu trả lời', function () use ($request) {
            $input = $this->input($request, ['number' => ['required', 'integer'], 'choice' => ['required', 'integer', 'min:0']], ['number' => 'số câu', 'choice' => 'đáp án']);

            return $this->success($this->theory->answer($this->student($request), (int) $input['number'], (int) $input['choice']));
        });
    }

    public function exams(Request $request): JsonResponse
    {
        return $this->attempt('tải lịch sử thi thử', fn () => $this->paginated(
            $this->student($request)->mockExams()->whereNotNull('submitted_at')->latest('submitted_at')->paginate(20),
            MockExamResource::class,
        ));
    }

    public function startExam(Request $request): JsonResponse
    {
        return $this->attempt('tạo đề thi thử', fn () => $this->created($this->paper($this->theory->start($this->student($request)))));
    }

    public function showExam(Request $request, int $exam): JsonResponse
    {
        return $this->attempt('tải bài thi', fn () => $this->success($this->paper($this->find($request, $exam))));
    }

    public function submitExam(Request $request, int $exam): JsonResponse
    {
        return $this->attempt('nộp bài thi', function () use ($request, $exam) {
            $input = $this->input($request, ['answers' => ['present', 'array'], 'answers.*' => ['integer', 'min:0', 'max:9']], ['answers' => 'bài làm', 'answers.*' => 'đáp án']);

            return $this->success($this->paper($this->theory->submit($this->find($request, $exam), $this->student($request), $input['answers'])));
        });
    }

    /**
     * Đề thi; đáp án chỉ kèm theo khi đã nộp.
     *
     * @return array{exam: MockExamResource, questions: mixed}
     */
    private function paper(MockExam $exam): array
    {
        return ['exam' => new MockExamResource($exam), 'questions' => $this->theory->paperQuestions($exam)];
    }

    private function find(Request $request, int $id): MockExam
    {
        return $this->student($request)->mockExams()->findOrFail($id);
    }
}
