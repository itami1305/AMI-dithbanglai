<?php

namespace App\Services\App;

use App\Exceptions\ApiException;
use App\Http\Resources\App\QuestionResource;
use App\Models\Chapter;
use App\Models\LicenseClass;
use App\Models\MockExam;
use App\Models\Question;
use App\Models\QuestionSet;
use App\Models\Student;
use App\Services\ExamGenerator;
use App\Support\SystemLog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Ôn câu hỏi và thi thử trên app. Đáp án chỉ trả về sau khi học viên đã chọn. */
class TheoryService
{
    public const FILTERS = ['all', 'unanswered', 'wrong', 'critical'];

    /** Số giây cho phép nộp trễ do mạng. */
    private const GRACE_SECONDS = 60;

    public function __construct(private StudentProgress $progress, private ExamGenerator $generator) {}

    public function set(Student $student): QuestionSet
    {
        return $this->progress->questionSet($student)
            ?? throw new ApiException(503, 'data_not_seeded', 'Chưa có bộ câu hỏi cho hạng của bạn. Vui lòng liên hệ AMI.');
    }

    public function licenseClass(Student $student): LicenseClass
    {
        return $this->progress->licenseClass($student)
            ?? throw new ApiException(503, 'data_not_seeded', 'Chưa có cấu trúc đề cho hạng của bạn. Vui lòng liên hệ AMI.');
    }

    /**
     * @return array<string, mixed>
     */
    public function overview(Student $student): array
    {
        $class = $this->licenseClass($student);
        $set = $this->set($student);
        $progress = $student->questionProgress()->pluck('is_correct', 'question_number');
        $questions = $set->questions()->get(['questions.number', 'questions.chapter_number']);
        $count = fn ($items): array => [
            'total' => $items->count(),
            'answered' => $items->filter(fn (Question $question): bool => $progress->has($question->number))->count(),
            'correct' => $items->filter(fn (Question $question): bool => (bool) $progress->get($question->number))->count(),
        ];

        return [
            'license_class' => ['code' => $class->code, 'name' => $class->name],
            'exam' => ['total' => $class->total, 'minutes' => $class->minutes, 'pass_score' => $class->pass_score],
            'all' => $count($questions),
            'critical' => $count($questions->filter(fn (Question $question): bool => (bool) $question->pivot->is_critical)),
            'wrong' => $questions->filter(fn (Question $question): bool => $progress->get($question->number) === false)->count(),
            'chapters' => Chapter::query()->whereIn('number', $questions->pluck('chapter_number')->unique())->orderBy('number')->get()
                ->map(fn (Chapter $chapter): array => ['number' => $chapter->number, 'name' => $chapter->name] + $count($questions->where('chapter_number', $chapter->number)))->all(),
        ];
    }

    /** @return BelongsToMany<Question, QuestionSet> */
    public function questions(Student $student, string $filter, ?int $chapter): BelongsToMany
    {
        $mine = fn (?bool $correct = null) => $student->questionProgress()->select('question_number')
            ->when($correct !== null, fn (Builder $query) => $query->where('is_correct', $correct));

        return $this->set($student)->questions()->orderBy('questions.number')
            ->when($chapter, fn ($query) => $query->where('chapter_number', $chapter))
            ->when($filter === 'critical', fn ($query) => $query->where('question_set_question.is_critical', true))
            ->when($filter === 'wrong', fn ($query) => $query->whereIn('questions.number', $mine(false)))
            ->when($filter === 'unanswered', fn ($query) => $query->whereNotIn('questions.number', $mine()));
    }

    /**
     * Chấm một câu và lưu tiến độ.
     *
     * @return array{is_correct: bool, correct_index: int, tip: ?string, explanation: ?string}
     */
    public function answer(Student $student, int $number, int $choice): array
    {
        $result = $this->check($this->set($student), $number, $choice);
        $this->saveProgress($student, [$number => $result['is_correct']]);

        return $result;
    }

    /**
     * Chấm một câu, không lưu gì. Dùng cho cả khách chưa đăng nhập.
     *
     * @return array{is_correct: bool, correct_index: int, tip: ?string, explanation: ?string}
     */
    public function check(QuestionSet $set, int $number, int $choice): array
    {
        $question = $set->questions()->where('questions.number', $number)->first()
            ?? throw new ApiException(404, 'question_not_found', "Không có câu {$number} trong bộ đề của bạn.");
        $this->assertChoice($question, $choice);

        return ['is_correct' => $question->correct_index === $choice] + $this->solution($question);
    }

    /** Còn bài cùng hạng chưa nộp và chưa hết giờ thì mở tiếp, để thoát app giữa chừng không mất bài. */
    public function start(Student $student): MockExam
    {
        $class = $this->licenseClass($student);
        $open = $student->mockExams()->whereNull('submitted_at')->where('license_class_code', $class->code)
            ->where('expires_at', '>', now())->latest('id')->first();
        if ($open !== null) {
            return $open;
        }

        $questions = $this->generator->generate($class);

        return $student->mockExams()->create([
            'license_class_code' => $class->code,
            'questions' => $questions->pluck('number')->all(),
            'total' => $questions->count(),
            'pass_score' => $class->pass_score,
            'expires_at' => now()->addMinutes($class->minutes),
        ]);
    }

    /**
     * @param  array<int|string, int>  $answers  {số câu: vị trí đáp án}
     */
    public function submit(MockExam $exam, Student $student, array $answers): MockExam
    {
        return DB::transaction(function () use ($exam, $student, $answers): MockExam {
            $exam = MockExam::query()->lockForUpdate()->findOrFail($exam->id);
            if ($exam->submitted_at !== null) {
                return $exam; // Gửi lại do mất mạng: trả đúng kết quả đã chấm.
            }
            $this->assertInTime($exam);
            ['attributes' => $attributes, 'results' => $results] = $this->grade($exam, $answers);
            $exam->update($attributes);
            $this->saveProgress($student, $results);

            return $exam;
        });
    }

    public function assertInTime(MockExam $exam): void
    {
        if (now()->greaterThan($exam->expires_at->copy()->addSeconds(self::GRACE_SECONDS))) {
            throw new ApiException(409, 'exam_expired', 'Bài thi đã quá giờ nộp. Hãy bắt đầu đề mới.');
        }
    }

    /**
     * Chấm bài, không lưu. Câu bỏ trống tính là sai.
     *
     * @param  array<int|string, int>  $answers  {số câu: vị trí đáp án}
     * @return array{attributes: array<string, mixed>, results: array<int, bool>}
     */
    public function grade(MockExam $exam, array $answers): array
    {
        $answers = array_intersect_key($answers, array_flip($exam->questions));
        $results = [];
        $criticalFailed = false;
        foreach ($this->examQuestions($exam) as $question) {
            $correct = array_key_exists($question->number, $answers) && (int) $answers[$question->number] === $question->correct_index;
            $criticalFailed = $criticalFailed || (! $correct && $question->pivot->is_critical);
            if (array_key_exists($question->number, $answers)) {
                $results[$question->number] = $correct;
            }
        }
        $score = count(array_filter($results));

        return [
            'attributes' => [
                'answers' => (object) $answers,
                'score' => $score,
                'critical_failed' => $criticalFailed,
                'passed' => $score >= $exam->pass_score && ! $criticalFailed,
                'submitted_at' => now(),
            ],
            'results' => $results,
        ];
    }

    /**
     * Câu hỏi của đề gửi cho app; đáp án chỉ kèm theo khi đã nộp.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function paperQuestions(MockExam $exam): Collection
    {
        $done = $exam->submitted_at !== null;

        return $this->examQuestions($exam)->map(fn (Question $question): array => (new QuestionResource($question))->resolve()
            + ($done ? ['choice' => $exam->answers[$question->number] ?? null] + $this->solution($question) : []));
    }

    /** @return Collection<int, Question> theo đúng thứ tự trong đề, có pivot is_critical */
    public function examQuestions(MockExam $exam): Collection
    {
        $set = QuestionSet::query()->where('code', LicenseClass::query()->where('code', $exam->license_class_code)->value('question_set_code'))->firstOrFail();
        $found = $set->questions()->whereIn('questions.number', $exam->questions)->get()->keyBy('number');

        return collect($exam->questions)->map(fn (int $number) => $found->get($number))->filter()->values();
    }

    /** @return array{correct_index: int, tip: ?string, explanation: ?string} */
    public function solution(Question $question): array
    {
        return [
            'correct_index' => $question->correct_index,
            'tip' => $question->tip,
            'explanation' => $question->explanation_status === 'approved' ? $question->explanation : null,
        ];
    }

    private function assertChoice(Question $question, int $choice): void
    {
        if ($choice < 0 || $choice >= count($question->options)) {
            throw new ApiException(422, 'validation_failed', 'Đáp án đã chọn không có trong câu hỏi.', ['choice' => ['Không hợp lệ.']]);
        }
    }

    /** @param array<int, bool> $results */
    private function saveProgress(Student $student, array $results): void
    {
        foreach (array_chunk($results, 100, true) as $chunk) {
            $student->questionProgress()->getModel()->newQuery()->upsert(
                collect($chunk)->map(fn (bool $correct, int $number): array => ['student_id' => $student->id, 'question_number' => $number, 'is_correct' => $correct, 'attempts' => 1])->values()->all(),
                ['student_id', 'question_number'],
                ['is_correct', 'attempts' => DB::raw('question_progress.attempts + 1'), 'updated_at'],
            );
        }
        SystemLog::audit('data.synced', ['model' => 'QuestionProgress', 'student_id' => $student->id, 'count' => count($results)]);
    }
}
