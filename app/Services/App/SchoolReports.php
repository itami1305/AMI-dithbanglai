<?php

namespace App\Services\App;

use App\Enums\BookingStatus;
use App\Enums\ExamEventStatus;
use App\Enums\TrainingCourseStatus;
use App\Enums\VolumeState;
use App\Models\Enrollment;
use App\Models\ExamRegistration;
use App\Models\SessionBooking;
use App\Models\Teacher;
use App\Models\TrainingCourse;
use App\Models\TrainingSession;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Báo cáo của trường: buổi dạy theo giáo viên, tiến độ theo khóa, kết quả sát hạch theo hạng.
 * Giáo viên dạy chỉ xem được số liệu buổi dạy của chính mình. Không có doanh thu, công nợ.
 */
class SchoolReports
{
    /** Loại báo cáo => nhãn và tiêu đề cột, dùng chung cho bảng trên web và tệp Excel. */
    public const TABS = [
        'teaching' => ['label' => 'Buổi dạy', 'columns' => ['Giáo viên', 'Ca đã dạy', 'Giờ dạy', 'Lượt có mặt', 'Lượt vắng', 'Km', 'Chưa ghi kết quả']],
        'courses' => ['label' => 'Tiến độ khóa', 'columns' => ['Khóa', 'Đang học', 'Tiến độ trung bình', 'Đủ khối lượng', 'Sắp đủ', 'Chưa đủ']],
        'exams' => ['label' => 'Kết quả sát hạch', 'columns' => ['Hạng', 'Lượt thi', 'Đỗ', 'Trượt', 'Chờ kết quả', 'Tỷ lệ đỗ']],
    ];

    public function __construct(private TrainingVolume $volume) {}

    /** @return list<string> */
    public function tabs(Teacher $viewer): array
    {
        return $viewer->isManager() ? array_keys(self::TABS) : ['teaching'];
    }

    /** @return Collection<int, list<string|int|float>> mỗi dòng theo đúng thứ tự cột của TABS */
    public function rows(Teacher $viewer, string $tab, CarbonInterface $from, CarbonInterface $to): Collection
    {
        return match ($tab) {
            'teaching' => $this->teaching($viewer, $from, $to),
            'courses' => $this->courses($viewer, $from, $to),
            'exams' => $this->exams($viewer, $from, $to),
        };
    }

    /** @return Collection<int, list<string|int|float>> */
    private function teaching(Teacher $viewer, CarbonInterface $from, CarbonInterface $to): Collection
    {
        return Teacher::query()
            ->when($viewer->isManager(), fn (Builder $query) => $query->where('exam_school_id', $viewer->exam_school_id), fn (Builder $query) => $query->whereKey($viewer->id))
            ->where(fn (Builder $query) => $query->where('status', 'approved')->orWhereHas('sessions', fn (Builder $query) => $query->whereBetween('starts_at', [$from, $to])))
            ->with(['sessions' => fn ($query) => $query->notCancelled()->whereBetween('starts_at', [$from, $to])->where('starts_at', '<=', now())->with('bookings.latestResult')])
            ->orderBy('name')->get()->toBase()
            ->map(function (Teacher $teacher): array {
                $bookings = $teacher->sessions->flatMap->bookings;
                $present = $bookings->where('status', BookingStatus::Completed);
                $taught = $teacher->sessions->filter(fn (TrainingSession $session): bool => $session->bookings->contains('status', BookingStatus::Completed));

                return [
                    $teacher->name,
                    $taught->count(),
                    round($taught->sum(fn (TrainingSession $session): float => $session->hours()), 1),
                    $present->count(),
                    $bookings->where('status', BookingStatus::Absent)->count(),
                    round($present->sum(fn (SessionBooking $booking): float => (float) $booking->latestResult?->km), 1),
                    $teacher->sessions->filter(fn (TrainingSession $session): bool => $session->ends_at->isPast())->flatMap->bookings->where('status', BookingStatus::Confirmed)->count(),
                ];
            });
    }

    /** @return Collection<int, list<string|int|float>> khóa có ngày học trong kỳ, tính trên học viên đang học */
    private function courses(Teacher $viewer, CarbonInterface $from, CarbonInterface $to): Collection
    {
        return TrainingCourse::query()->where('exam_school_id', $viewer->exam_school_id)->where('status', '!=', TrainingCourseStatus::Cancelled)
            ->whereDate('starts_on', '<=', $to)->where(fn (Builder $query) => $query->whereNull('ends_on')->orWhereDate('ends_on', '>=', $from))
            ->with(['enrollments' => fn ($query) => $query->where('status', 'studying')->with(['student.bookings.session', 'student.bookings.latestResult'])])
            ->orderByDesc('starts_on')->get()->toBase()
            ->map(function (TrainingCourse $course): array {
                $volumes = $course->enrollments->toBase()->map(fn (Enrollment $enrollment): array => $this->volume->evaluate($enrollment->student->setRelation('enrollment', $enrollment)));
                $count = fn (VolumeState ...$states): int => $volumes->filter(fn (array $volume): bool => in_array($volume['state'], $states, true))->count();

                return [
                    trim("{$course->code} {$course->name}"),
                    $volumes->count(),
                    (int) round($volumes->avg('percent') ?? 0).'%',
                    $count(VolumeState::Enough, VolumeState::Unchecked),
                    $count(VolumeState::Near),
                    $count(VolumeState::Short, VolumeState::Unset),
                ];
            });
    }

    /** @return Collection<int, list<string|int|float>> */
    private function exams(Teacher $viewer, CarbonInterface $from, CarbonInterface $to): Collection
    {
        return ExamRegistration::query()->with('event')
            ->whereHas('event', fn (Builder $query) => $query->where('exam_school_id', $viewer->exam_school_id)->whereIn('status', [ExamEventStatus::Approved, ExamEventStatus::Finished])
                ->whereBetween('starts_at', [$from, $to])->where('starts_at', '<=', now()))
            ->get()->toBase()->groupBy(fn (ExamRegistration $registration): string => $registration->event->license_class_code)->sortKeys()
            ->map(function (Collection $rows, string $class): array {
                $outcomes = $rows->countBy(fn (ExamRegistration $registration): string => $registration->outcome());
                $passed = $outcomes['passed'] ?? 0;
                $known = $passed + ($outcomes['failed'] ?? 0);

                return ["Hạng {$class}", $rows->count(), $passed, $outcomes['failed'] ?? 0, $outcomes['waiting'] ?? 0, $known > 0 ? round($passed / $known * 100).'%' : 'Chưa có'];
            })->values();
    }
}
