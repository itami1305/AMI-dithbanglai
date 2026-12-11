<?php

namespace App\Http\Controllers;

use App\Models\Chapter;
use App\Services\ExamBuilder;
use App\Services\QuestionBank;
use App\Services\QuizClasses;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Toàn bộ đáp án được giữ ở server. Trình duyệt chỉ nhận từng câu theo vị trí trong
 * phiên làm bài; đáp án và mẹo chỉ trả về sau khi đã chọn (ôn thi) hoặc đã nộp (thi thử).
 */
class QuizController extends Controller
{
    private const MAX_OPEN = 3;       // số phiên làm bài giữ cùng lúc (nhiều tab)

    private const GRACE_SECONDS = 15; // bù độ trễ mạng khi nộp bài

    public function __construct(private QuestionBank $bank, private ExamBuilder $builder, private QuizClasses $classes) {}

    public function show()
    {
        return $this->tryAction('tải trang thi thử', function () {
            $classes = $this->classes->all();

            return view('pages.exam', [
                'classes' => $classes,
                'stats' => $this->bank->stats($classes),
                'chapters' => Schema::hasTable('chapters')
                    ? Chapter::query()->pluck('name', 'number')->all() : config('quiz.chapters'),
            ]);
        });
    }

    public function start(Request $request): JsonResponse
    {
        return $this->tryAction('bắt đầu bài thi', function () use ($request) {
            $input = $request->validate([
                'class' => ['required', Rule::in(array_keys($this->classes->all()))],
                'mode' => ['required', Rule::in(['study', 'exam'])],
                'filter' => ['nullable', 'regex:/^(all|dl|ch[1-6])$/'],
            ]);

            $class = $this->classes->all()[$input['class']];
            $exam = $input['mode'] === 'exam';
            $ids = $exam ? $this->builder->exam($class) : $this->builder->study($class, $input['filter'] ?? 'all');

            abort_if($ids === [], 422, 'Chuyên đề này không có câu hỏi cho hạng đã chọn.');

            $key = Str::random(24);
            $quizzes = $request->session()->get('quizzes', []);
            $quizzes[$key] = [
                'class' => $input['class'],
                'class_config' => $class,
                'mode' => $input['mode'],
                'ids' => $ids,
                'answers' => [],
                'expires_at' => $exam ? now()->timestamp + $class['minutes'] * 60 : null,
                'submitted' => false,
            ];
            $request->session()->put('quizzes', array_slice($quizzes, -self::MAX_OPEN, null, true));

            return response()->json([
                'quiz' => $key,
                'total' => count($ids),
                'seconds' => $exam ? $class['minutes'] * 60 : null,
            ]);
        });
    }

    public function question(Request $request): JsonResponse
    {
        return $this->tryAction('tải câu hỏi', function () use ($request) {
            [$key, $quiz, $index] = $this->resolve($request);
            $question = $this->bank->find($quiz['ids'][$index]);
            $study = $quiz['mode'] === 'study';
            $class = $quiz['class_config'];

            $payload = [
                'number' => $question['id'],
                'text' => $question['q'],
                'options' => $question['options'],
                'image' => $this->imageUrl($question, $key, $index),
                // Thi thử: như phòng thi, không đánh dấu câu điểm liệt.
                'critical' => $study && $this->bank->isCritical($question, $class),
            ];

            if ($study && isset($quiz['answers'][$index])) {
                $payload['choice'] = $quiz['answers'][$index];
                $payload['correct'] = $question['correct'];
                $payload['tip'] = $question['tip'];
            }

            return response()->json($payload);
        });
    }

    /** Chỉ dùng cho chế độ ôn thi: chốt lần chọn đầu tiên rồi mới trả đáp án. */
    public function answer(Request $request): JsonResponse
    {
        return $this->tryAction('ghi nhận câu trả lời', function () use ($request) {
            [$key, $quiz, $index] = $this->resolve($request);
            abort_unless($quiz['mode'] === 'study', 403);

            $question = $this->bank->find($quiz['ids'][$index]);
            $input = $request->validate([
                'choice' => ['required', 'integer', 'min:0', 'max:'.(count($question['options']) - 1)],
            ]);

            $choice = $quiz['answers'][$index] ?? (int) $input['choice'];
            $request->session()->put("quizzes.{$key}.answers.{$index}", $choice);

            return response()->json([
                'choice' => $choice,
                'correct' => $question['correct'],
                'tip' => $question['tip'],
            ]);
        });
    }

    public function submit(Request $request): JsonResponse
    {
        return $this->tryAction('nộp bài thi', function () use ($request) {
            [$key, $quiz] = $this->quiz($request);
            abort_unless($quiz['mode'] === 'exam', 403);
            abort_if($quiz['submitted'], 409, 'Bài thi này đã được nộp.');

            $input = $request->validate([
                'answers' => ['present', 'array', 'max:'.count($quiz['ids'])],
                'answers.*' => ['nullable', 'integer', 'min:0', 'max:9'],
            ]);

            $request->session()->put("quizzes.{$key}.submitted", true);

            $class = $quiz['class_config'];
            $late = now()->timestamp > $quiz['expires_at'] + self::GRACE_SECONDS;
            $score = 0;
            $failedCritical = false;
            $wrong = [];

            foreach ($quiz['ids'] as $index => $id) {
                $question = $this->bank->find($id);
                $choice = $input['answers'][$index] ?? null;
                $choice = $choice === null ? null : (int) $choice;

                if ($choice === $question['correct']) {
                    $score++;

                    continue;
                }

                $failedCritical = $failedCritical || $this->bank->isCritical($question, $class);
                $wrong[] = [
                    'position' => $index + 1,
                    'number' => $id,
                    'critical' => $this->bank->isCritical($question, $class),
                    'text' => $question['q'],
                    'image' => $this->imageUrl($question, $key, $index),
                    'chosen' => $choice === null ? null : ($question['options'][$choice] ?? null),
                    'answer' => $question['options'][$question['correct']],
                    'tip' => $question['tip'],
                ];
            }

            return response()->json([
                'score' => $score,
                'total' => count($quiz['ids']),
                'pass' => $class['pass'],
                'className' => $class['name'],
                'passed' => ! $late && ! $failedCritical && $score >= $class['pass'],
                'failedCritical' => $failedCritical,
                'late' => $late,
                'wrong' => $wrong,
            ]);
        });
    }

    /** Ảnh câu hỏi chỉ xem được trong đúng phiên làm bài; URL không lộ số câu. */
    public function image(Request $request, string $quiz, int $index): BinaryFileResponse
    {
        return $this->tryAction('tải hình câu hỏi', function () use ($request, $quiz, $index) {
            $state = $request->session()->get("quizzes.{$quiz}");
            abort_unless($state && isset($state['ids'][$index]), 404);

            $file = $this->bank->imageFile($this->bank->find($state['ids'][$index]));
            abort_unless($file !== null, 404);

            return response()->file($file);
        });
    }

    private function imageUrl(array $question, string $key, int $index): ?string
    {
        return $this->bank->imageFile($question)
            ? route('quiz.image', ['quiz' => $key, 'index' => $index], false)
            : null;
    }

    /** @return array{0: string, 1: array} */
    private function quiz(Request $request): array
    {
        $key = $request->validate(['quiz' => ['required', 'alpha_num', 'size:24']])['quiz'];
        $quiz = $request->session()->get("quizzes.{$key}");
        abort_unless($quiz, 410, 'Phiên làm bài đã hết hạn. Vui lòng bắt đầu lại.');

        return [$key, $quiz];
    }

    /** @return array{0: string, 1: array, 2: int} */
    private function resolve(Request $request): array
    {
        [$key, $quiz] = $this->quiz($request);
        $index = (int) $request->validate(['index' => ['required', 'integer', 'min:0']])['index'];
        abort_unless(isset($quiz['ids'][$index]), 404);

        return [$key, $quiz, $index];
    }
}
