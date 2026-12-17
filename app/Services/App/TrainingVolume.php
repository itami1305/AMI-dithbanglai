<?php

namespace App\Services\App;

use App\Enums\TrainingType;
use App\Enums\VolumeState;
use App\Models\BookingResult;
use App\Models\Enrollment;
use App\Models\SessionBooking;
use App\Models\Student;
use Illuminate\Support\Collection;

/**
 * So khối lượng đã học với bản chụp định mức trong hồ sơ. Nơi duy nhất xét Đủ / Sắp đủ / Chưa đủ.
 * Số giáo viên ghi chỉ để tham khảo: chưa có số chính thức thì cao nhất là "Chờ đối chiếu".
 */
class TrainingVolume
{
    /** Từ mức này của chỉ tiêu thấp nhất thì tính là sắp đủ. */
    public const NEAR_PERCENT = 85;

    /**
     * @return array{state: VolumeState, percent: int, parts: list<array<string, mixed>>, missing: list<string>}
     */
    public function evaluate(Student $student): array
    {
        $enrollment = $student->enrollment;
        $recorded = $enrollment?->requirements ? $this->recorded($student) : [];
        $parts = array_map(fn (array $row): array => $this->part($row, $enrollment->official[$row['key']] ?? null, $recorded[$row['key']] ?? 0), $enrollment?->requirements ?? []);
        $required = collect($parts)->whereNotNull('target');
        $percent = (int) floor($required->avg('percent') ?? 0);

        return [
            'state' => $this->overall($enrollment, $required),
            'percent' => $percent,
            'parts' => $parts,
            'missing' => $required->where('state', '!=', VolumeState::Enough->value)->map(fn (array $part): string => $part['state'] === VolumeState::Unchecked->value
                ? "{$part['label']} chưa có số chính thức"
                : "{$part['label']} còn thiếu ".TrainingRules::number($part['required'] - $part['value'])." {$part['unit']}")->values()->all(),
        ];
    }

    /**
     * Cộng dồn số giáo viên ghi theo chỉ tiêu. Mô tô không tách sân và đường nên cộng chung.
     *
     * @return array<string, float>
     */
    public function recorded(Student $student): array
    {
        $results = $this->results($student);
        $sum = fn (string $column, TrainingType ...$types): float => round((float) $results
            ->filter(fn (BookingResult $result): bool => in_array($result->getRelation('session')->type, $types, true))->sum($column), 1);

        return [
            'theory_hours' => $sum('hours', TrainingType::Theory),
            'practice_hours' => $sum('hours', TrainingType::Yard, TrainingType::Road),
            'practice_km' => $sum('km', TrainingType::Yard, TrainingType::Road),
            'yard_hours' => $sum('hours', TrainingType::Yard),
            'yard_km' => $sum('km', TrainingType::Yard),
            'road_hours' => $sum('hours', TrainingType::Road),
            'road_km' => $sum('km', TrainingType::Road),
            'cabin_hours' => $sum('hours', TrainingType::Cabin),
        ];
    }

    /**
     * Kết quả có hiệu lực (bản mới nhất, có mặt) của các buổi, mới nhất trước.
     *
     * @return Collection<int, BookingResult>
     */
    public function results(Student $student): Collection
    {
        // Danh sách nhiều học viên thì nạp sẵn bookings để không truy vấn từng người.
        $bookings = $student->relationLoaded('bookings') ? $student->bookings : $student->bookings()->with(['latestResult', 'session'])->get();

        return $bookings
            ->filter(fn (SessionBooking $booking): bool => (bool) $booking->latestResult?->present)
            ->sortByDesc(fn (SessionBooking $booking) => $booking->session->starts_at)
            ->map(fn (SessionBooking $booking) => $booking->latestResult->setRelation('session', $booking->session))
            ->values();
    }

    /**
     * Điểm bất thường của một buổi sắp lưu, theo giới hạn phiên DAT trong bộ quy định.
     *
     * @return list<string>
     */
    public function abnormal(SessionBooking $booking, float $hours, float $km): array
    {
        $limits = ($booking->student->enrollment?->ruleSet ?? app(TrainingRules::class)->on($booking->session->starts_at))->limits;
        $number = TrainingRules::number(...);
        $speed = $hours > 0 ? $km / $hours : 0;
        $issues = [];

        if ($booking->session->type === TrainingType::Road) {
            $day = $booking->session->starts_at->toDateString();
            $total = $hours + $this->results($booking->student)
                ->filter(fn (BookingResult $result): bool => $result->session_booking_id !== $booking->id && $result->getRelation('session')->type === TrainingType::Road && $result->getRelation('session')->starts_at->toDateString() === $day)
                ->sum('hours');
            if ($hours > $limits['session_max_hours']) {
                $issues[] = "Buổi {$number($hours)} giờ, quá {$number($limits['session_max_hours'])} giờ của một phiên DAT.";
            }
            if ($total > $limits['day_max_hours']) {
                $issues[] = "Học viên chạy {$number($total)} giờ trong ngày, quá {$number($limits['day_max_hours'])} giờ.";
            }
        }
        if ($speed > $limits['max_average_speed']) {
            $issues[] = "Vận tốc trung bình {$number($speed)} km/h, cao bất thường.";
        }

        return $issues;
    }

    /**
     * @param  array{key: string, label: string, unit: string, law: int|float|null, target: int|float|null, ratio: int|float|null}  $row
     * @return array<string, mixed>
     */
    private function part(array $row, int|float|null $official, int|float $recorded): array
    {
        $value = $official ?? $recorded;
        $required = $row['target'] === null ? null : round($row['target'] * ($row['ratio'] ?? 100) / 100, 1);
        $percent = $required ? min(100, (int) floor($value / $required * 100)) : null;
        $state = match (true) {
            $percent === null => null,
            $percent >= 100 => $official === null ? VolumeState::Unchecked : VolumeState::Enough,
            $percent >= self::NEAR_PERCENT => VolumeState::Near,
            default => VolumeState::Short,
        };

        return $row + [
            'value' => $value, 'required' => $required, 'percent' => $percent,
            'official' => $official !== null, 'recorded' => $recorded,
            'state' => $state?->value, 'state_label' => $state?->label() ?? 'Chỉ theo dõi',
        ];
    }

    /** @param Collection<int, array<string, mixed>> $required */
    private function overall(?Enrollment $enrollment, Collection $required): VolumeState
    {
        return match (true) {
            $enrollment?->training_rule_set_id === null, $required->isEmpty() => VolumeState::Unset,
            $required->every(fn (array $part): bool => $part['state'] === VolumeState::Enough->value) => VolumeState::Enough,
            $required->min('percent') >= 100 => VolumeState::Unchecked,
            $required->min('percent') >= self::NEAR_PERCENT => VolumeState::Near,
            default => VolumeState::Short,
        };
    }
}
