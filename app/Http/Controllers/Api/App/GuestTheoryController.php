<?php

namespace App\Http\Controllers\Api\App;

use App\Http\Controllers\Api\ApiController;
use App\Http\Resources\App\MockExamResource;
use App\Http\Resources\App\QuestionResource;
use App\Models\MockExam;
use App\Services\App\GuestExam;
use App\Services\App\TheoryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Ôn câu hỏi và thi thử khi chưa đăng nhập. Không lưu tiến độ hay bài làm. */
class GuestTheoryController extends ApiController
{
    public function __construct(private TheoryService $theory, private GuestExam $exams) {}

    public function classes(): JsonResponse
    {
        return $this->attempt('tải danh sách hạng bằng', fn () => $this->success($this->exams->classes()));
    }

    public function questions(Request $request): JsonResponse
    {
        return $this->attempt('tải câu hỏi', function () use ($request) {
            $input = $this->input($request, [
                'license_class' => ['required', 'string', 'max:10'],
                'filter' => ['nullable', Rule::in(['all', 'critical'])],
                'chapter' => ['nullable', 'integer', 'min:1'],
                'after' => ['nullable', 'integer', 'min:0'],
            ], ['license_class' => 'hạng bằng', 'filter' => 'bộ lọc', 'chapter' => 'chương', 'after' => 'vị trí']);
            $query = $this->exams->questions($input['license_class'], ($input['filter'] ?? 'all') === 'critical', isset($input['chapter']) ? (int) $input['chapter'] : null);

            return $this->success(
                QuestionResource::collection((clone $query)->where('questions.number', '>', (int) ($input['after'] ?? 0))->limit(20)->get()),
                meta: ['total' => $query->count()],
            );
        });
    }

    public function answer(Request $request): JsonResponse
    {
        return $this->attempt('chấm câu trả lời', function () use ($request) {
            $input = $this->input($request, [
                'license_class' => ['required', 'string', 'max:10'],
                'number' => ['required', 'integer'],
                'choice' => ['required', 'integer', 'min:0'],
            ], ['license_class' => 'hạng bằng', 'number' => 'số câu', 'choice' => 'đáp án']);

            return $this->success($this->theory->check($this->exams->set($input['license_class']), (int) $input['number'], (int) $input['choice']));
        });
    }

    public function startExam(Request $request): JsonResponse
    {
        return $this->attempt('tạo đề thi thử', function () use ($request) {
            $input = $this->input($request, ['license_class' => ['required', 'string', 'max:10']], ['license_class' => 'hạng bằng']);
            $exam = $this->exams->start($input['license_class']);

            return $this->created($this->paper($exam) + ['ticket' => $this->exams->ticket($exam)]);
        });
    }

    public function submitExam(Request $request): JsonResponse
    {
        return $this->attempt('nộp bài thi', function () use ($request) {
            $input = $this->input($request, [
                'ticket' => ['required', 'string', 'max:5000'],
                'answers' => ['present', 'array'],
                'answers.*' => ['integer', 'min:0', 'max:9'],
            ], ['ticket' => 'mã đề', 'answers' => 'bài làm', 'answers.*' => 'đáp án']);

            return $this->success($this->paper($this->exams->submit($input['ticket'], $input['answers'])));
        });
    }

    /** @return array{exam: MockExamResource, questions: mixed} */
    private function paper(MockExam $exam): array
    {
        return ['exam' => new MockExamResource($exam), 'questions' => $this->theory->paperQuestions($exam)];
    }
}
