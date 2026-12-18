<?php

namespace App\Services\App;

use App\Enums\ExamEventStatus;
use App\Enums\TrainingCourseStatus;
use App\Models\ExamRegistration;
use App\Models\LicenseClass;
use App\Models\QuestionSet;
use App\Models\Student;
use App\Models\TrainingCourse;
use Carbon\CarbonInterface;
use Illuminate\Support\Arr;

/** Tính tiến độ học của học viên từ khối lượng đào tạo và dữ liệu ôn tập. */
class StudentProgress
{
    public const DEFAULT_CLASS = 'B';

    /** Mốc học: nhóm chỉ tiêu trong hồ sơ (phần đầu của key) và các ngày của khóa thuộc mốc đó, ngày => chữ đứng trước ngày. */
    private const STEPS = [
        'theory' => ['label' => 'Học lý thuyết', 'dates' => []],
        'cabin' => ['label' => 'Học lái trên cabin', 'dates' => []],
        'practice' => ['label' => 'Học thực hành', 'dates' => []],
        'yard' => ['label' => 'Thực hành sân tập, sa hình', 'dates' => ['basic_yard_on' => 'Sân thô từ', 'figure_yard_on' => 'Sa hình từ']],
        'road' => ['label' => 'Chạy đường trường (DAT)', 'dates' => ['dat_starts_on' => 'Từ']],
    ];

    /** Ngày kiểm tra của khóa. App không có kết quả kiểm tra nên chỉ tính là xong khi hồ sơ đã hoàn thành khóa. */
    private const TESTS = ['theory_test_on' => 'Kiểm tra lý thuyết', 'practice_test_on' => 'Kiểm tra thực hành'];

    public function __construct(private TrainingVolume $volume) {}

    public function licenseClass(Student $student): ?LicenseClass
    {
        $code = $student->enrollment?->license_class_code ?? self::DEFAULT_CLASS;

        return LicenseClass::query()->where('code', $code)->first();
    }

    public function questionSet(Student $student): ?QuestionSet
    {
        return QuestionSet::query()->where('code', $this->licenseClass($student)?->question_set_code)->first();
    }

    /**
     * Phần trăm khóa học là trung bình các chỉ tiêu có định mức, tính trên mức phải đạt.
     *
     * @return array{percent: int, state: string, state_label: string, parts: list<array<string, mixed>>}
     */
    public function summary(Student $student): array
    {
        $volume = $this->volume->evaluate($student);

        return [
            'percent' => $volume['percent'],
            'state' => $volume['state']->value,
            'state_label' => $volume['state']->label(),
            'parts' => array_map(fn (array $part): array => Arr::only($part, ['key', 'label', 'unit', 'value', 'target', 'required', 'percent', 'official', 'state', 'state_label']), $volume['parts']),
        ];
    }

    /**
     * Số câu hỏi đã ôn trên app. Đây là tự ôn, không phải giờ lý thuyết theo luật.
     *
     * @return array{done: int, total: int}
     */
    public function questions(Student $student): array
    {
        $set = $this->questionSet($student);

        return [
            'done' => $set ? $student->questionProgress()->whereIn('question_number', $set->questions()->select('questions.number'))->count() : 0,
            'total' => $set?->questions()->count() ?? 0,
        ];
    }

    /**
     * Các mốc khóa học: done | current | todo. Dựng từ lịch khóa trường khai, chỉ tiêu trong hồ sơ và kỳ thi thật;
     * mốc nào chưa có dữ liệu thì không hiện.
     *
     * @param  array{parts: list<array<string, mixed>>}  $summary
     * @return list<array{key: string, label: string, detail: string, state: string}>
     */
    public function milestones(Student $student, array $summary): array
    {
        $course = $student->enrollment?->trainingCourse;
        if ($course?->status === TrainingCourseStatus::Cancelled) {
            $course = null;
        }
        $completed = $student->enrollment?->completed_at;
        $finished = $completed !== null && ! $completed->isFuture();

        $rows = array_filter([
            $this->openingMilestone($course),
            ...$this->learningMilestones($course, $summary),
            ...$this->testMilestones($course, $finished),
        ]);
        // Trường xếp thứ tự học khác nhau nên sắp theo ngày; mốc không có ngày đứng sau mốc liền trước nó.
        $last = '';
        foreach ($rows as &$row) {
            $last = $row['date'] = $row['date']?->toDateString() ?? $last;
        }
        unset($row);

        return collect($rows)->sortBy('date')
            ->push($this->completionMilestone($course, $completed, $finished), $this->examMilestone($student, $course))
            ->filter()->map(fn (array $row): array => Arr::except($row, 'date'))->values()->all();
    }

    /** @return array{key: string, label: string, detail: string, state: string, date: CarbonInterface}|null */
    private function openingMilestone(?TrainingCourse $course): ?array
    {
        $date = $course?->public_starts_on ?? $course?->starts_on;

        return $date ? ['key' => 'opening', 'label' => 'Khai giảng', 'detail' => 'Ngày '.$date->format('d/m/Y'), 'state' => $date->isFuture() ? 'todo' : 'done', 'date' => $date] : null;
    }

    /**
     * @param  array{parts: list<array<string, mixed>>}  $summary
     * @return list<array{key: string, label: string, detail: string, state: string, date: CarbonInterface|null}>
     */
    private function learningMilestones(?TrainingCourse $course, array $summary): array
    {
        $required = collect($summary['parts'])->whereNotNull('target');
        $rows = [];
        foreach (self::STEPS as $key => $step) {
            $parts = $required->filter(fn (array $part): bool => str_starts_with($part['key'], $key.'_'));
            $dates = collect($step['dates'])->map(fn (string $prefix, string $column): ?CarbonInterface => $course?->{$column})->filter();
            if ($parts->isEmpty() && $dates->isEmpty()) {
                continue;
            }
            $started = $parts->sum('value') > 0 || $dates->contains(fn (CarbonInterface $date): bool => ! $date->isFuture());
            $rows[] = [
                'key' => $key,
                'label' => $step['label'],
                'detail' => $dates->map(fn (CarbonInterface $date, string $column): string => $step['dates'][$column].' '.$date->format('d/m/Y'))->values()
                    ->concat($parts->map(fn (array $part): string => TrainingRules::number($part['value']).'/'.TrainingRules::number($part['target']).' '.$part['unit']))->implode(' · '),
                'state' => $parts->isNotEmpty() && $parts->min('percent') >= 100 ? 'done' : ($started ? 'current' : 'todo'),
                'date' => $dates->min(),
            ];
        }

        return $rows;
    }

    /** @return list<array{key: string, label: string, detail: string, state: string, date: CarbonInterface}> */
    private function testMilestones(?TrainingCourse $course, bool $finished): array
    {
        $rows = [];
        foreach (self::TESTS as $column => $label) {
            $date = $course?->{$column};
            if ($date) {
                $waiting = ! $finished && $date->lt(today());
                $rows[] = ['key' => $column, 'label' => $label, 'detail' => 'Ngày '.$date->format('d/m/Y').($waiting ? ' · chờ trường xác nhận' : ''), 'state' => $finished ? 'done' : ($date->isFuture() ? 'todo' : 'current'), 'date' => $date];
            }
        }

        return $rows;
    }

    /** @return array{key: string, label: string, detail: string, state: string}|null */
    private function completionMilestone(?TrainingCourse $course, ?CarbonInterface $completed, bool $finished): ?array
    {
        $date = $completed ?? $course?->ends_on;

        return $date ? ['key' => 'completion', 'label' => 'Hoàn thành khóa', 'detail' => ($finished ? 'Ngày ' : ($completed ? 'Dự kiến ' : 'Bế giảng ')).$date->format('d/m/Y'), 'state' => $finished ? 'done' : 'todo'] : null;
    }

    /** @return array{key: string, label: string, detail: string, state: string}|null */
    private function examMilestone(Student $student, ?TrainingCourse $course): ?array
    {
        $exams = $student->examRegistrations()->whereHas('event', fn ($query) => $query->whereIn('status', [ExamEventStatus::Approved, ExamEventStatus::Finished]))
            ->with('event')->get()->sortBy('event.starts_at');
        $passed = $exams->first(fn (ExamRegistration $exam): bool => $exam->event->status === ExamEventStatus::Finished && $this->results($exam, 'passed') === count(ExamRegistration::PARTS));
        $next = $exams->first(fn (ExamRegistration $exam): bool => $exam->event->status === ExamEventStatus::Approved && $exam->event->starts_at->isFuture());
        $latest = $exams->last();
        [$detail, $state] = match (true) {
            $passed !== null => ['Đã đỗ ngày '.$passed->event->starts_at->format('d/m/Y'), 'done'],
            $next !== null => ['Thi ngày '.$next->event->starts_at->format('d/m/Y'), 'current'],
            $latest !== null => [$this->results($latest, 'failed') > 0 ? 'Chưa đạt, chờ lịch thi lại' : 'Đã thi ngày '.$latest->event->starts_at->format('d/m/Y').', chờ kết quả', 'current'],
            $course?->exam_expected_on !== null => ['Dự kiến '.$course->exam_expected_on->format('d/m/Y'), 'todo'],
            default => [null, null],
        };

        return $detail ? ['key' => 'exam', 'label' => 'Thi sát hạch', 'detail' => $detail, 'state' => $state] : null;
    }

    /** Số phần thi có kết quả này. */
    private function results(ExamRegistration $exam, string $result): int
    {
        return count(array_keys(array_intersect_key($exam->results ?? [], ExamRegistration::PARTS), $result, true));
    }
}
