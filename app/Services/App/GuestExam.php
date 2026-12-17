<?php

namespace App\Services\App;

use App\Exceptions\ApiException;
use App\Models\Chapter;
use App\Models\LicenseClass;
use App\Models\MockExam;
use App\Models\Question;
use App\Models\QuestionSet;
use App\Services\ExamGenerator;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Crypt;

/**
 * Ôn tập và thi thử của khách. Không ghi database: đề và giờ hết hạn nằm trong mã đề đã mã hóa,
 * app gửi lại mã này khi nộp bài.
 */
class GuestExam
{
    public function __construct(private TheoryService $theory, private ExamGenerator $generator) {}

    /** @return list<array<string, mixed>> */
    public function classes(): array
    {
        $names = Chapter::query()->pluck('name', 'number');
        $sets = QuestionSet::query()->with('questions:number,chapter_number')->get()->keyBy('code');

        return LicenseClass::query()->where('is_active', true)->orderBy('sort_order')->get()->map(function (LicenseClass $class) use ($names, $sets): array {
            $questions = $sets->get($class->question_set_code)?->questions ?? collect();

            return [
                'code' => $class->code,
                'name' => $class->name,
                'description' => $class->description,
                'total' => $class->total,
                'minutes' => $class->minutes,
                'pass_score' => $class->pass_score,
                'question_total' => $questions->count(),
                'critical_total' => $questions->filter(fn (Question $question): bool => (bool) $question->pivot->is_critical)->count(),
                'chapters' => $questions->countBy('chapter_number')->sortKeys()
                    ->map(fn (int $count, int $number): array => ['number' => $number, 'name' => $names[$number] ?? "Chương {$number}", 'total' => $count])->values(),
            ];
        })->all();
    }

    public function licenseClass(string $code): LicenseClass
    {
        return LicenseClass::query()->where('is_active', true)->where('code', $code)->first()
            ?? throw new ApiException(404, 'license_class_not_found', 'Hạng bằng này không còn trong danh sách. Hãy chọn hạng khác.');
    }

    public function set(string $code): QuestionSet
    {
        return QuestionSet::query()->where('code', $this->licenseClass($code)->question_set_code)->first()
            ?? throw new ApiException(503, 'data_not_seeded', 'Chưa có bộ câu hỏi cho hạng này. Vui lòng liên hệ AMI.');
    }

    /** @return BelongsToMany<Question, QuestionSet> */
    public function questions(string $code, bool $criticalOnly, ?int $chapter): BelongsToMany
    {
        return $this->set($code)->questions()->orderBy('questions.number')
            ->when($chapter, fn ($query) => $query->where('chapter_number', $chapter))
            ->when($criticalOnly, fn ($query) => $query->where('question_set_question.is_critical', true));
    }

    /** Bài thi chỉ dựng trong bộ nhớ, không lưu. */
    public function start(string $code): MockExam
    {
        $class = $this->licenseClass($code);

        return $this->make($class, $this->generator->generate($class)->pluck('number')->all(), now(), now()->addMinutes($class->minutes));
    }

    public function ticket(MockExam $exam): string
    {
        return Crypt::encryptString(json_encode([
            'guest_exam' => 1,
            'class' => $exam->license_class_code,
            'questions' => $exam->questions,
            'started' => $exam->created_at->getTimestamp(),
            'expires' => $exam->expires_at->getTimestamp(),
        ], JSON_THROW_ON_ERROR));
    }

    /** @param array<int|string, int> $answers */
    public function submit(string $ticket, array $answers): MockExam
    {
        try {
            $data = json_decode(Crypt::decryptString($ticket), true);
        } catch (DecryptException) {
            $data = null;
        }
        if (! is_array($data) || ! isset($data['guest_exam'])) {
            throw new ApiException(422, 'invalid_ticket', 'Đề thi không hợp lệ. Hãy bắt đầu đề mới.');
        }

        $timezone = config('app.timezone');
        $exam = $this->make(
            $this->licenseClass($data['class']),
            $data['questions'],
            Carbon::createFromTimestamp($data['started'], $timezone),
            Carbon::createFromTimestamp($data['expires'], $timezone),
        );
        $this->theory->assertInTime($exam);

        return $exam->fill($this->theory->grade($exam, $answers)['attributes']);
    }

    /** @param list<int> $questions */
    private function make(LicenseClass $class, array $questions, CarbonInterface $startedAt, CarbonInterface $expiresAt): MockExam
    {
        $exam = new MockExam([
            'license_class_code' => $class->code,
            'questions' => $questions,
            'total' => count($questions),
            'pass_score' => $class->pass_score,
            'expires_at' => $expiresAt,
        ]);
        $exam->created_at = $startedAt;

        return $exam;
    }
}
