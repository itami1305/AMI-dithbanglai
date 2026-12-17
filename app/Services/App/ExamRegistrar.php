<?php

namespace App\Services\App;

use App\Enums\ExamEventStatus;
use App\Enums\VolumeState;
use App\Exceptions\ApiException;
use App\Models\ExamEvent;
use App\Models\ExamRegistration;
use App\Models\Student;
use App\Support\AppSettings;
use Illuminate\Support\Facades\DB;

/**
 * Xếp học viên vào kỳ thi và kiểm tra điều kiện. Chưa lập học phí hoặc còn nợ học phí luôn bị chặn.
 * Chưa đủ khối lượng đào tạo thì chặn hoặc chỉ cảnh báo theo cấu hình app_exam_block_volume.
 */
class ExamRegistrar
{
    public const VOLUME = 'training_volume';

    public function __construct(private TrainingVolume $volume, private AppNotifier $notifier) {}

    /**
     * @return list<array{code: string, message: string, blocking: bool}> rỗng khi đủ điều kiện
     */
    public function issues(ExamEvent $event, Student $student): array
    {
        $issues = [];
        $enrollment = $student->enrollment;

        if ($enrollment?->exam_school_id !== $event->exam_school_id || $enrollment->license_class_code !== $event->license_class_code) {
            $issues[] = ['code' => 'wrong_course', 'message' => 'Khác trường hoặc khác hạng thi', 'blocking' => true];
        }
        if ($student->examRegistrations()->whereHas('event', fn ($query) => $query->whereIn('status', [ExamEventStatus::Pending, ExamEventStatus::Approved]))->exists()) {
            $issues[] = ['code' => 'already_registered', 'message' => 'Đang chờ một kỳ thi khác', 'blocking' => true];
        }
        if (! $student->hasTuition()) {
            $issues[] = ['code' => 'no_tuition', 'message' => 'Chưa lập học phí', 'blocking' => true];
        } elseif ($student->debt() > 0) {
            $issues[] = ['code' => 'has_debt', 'message' => 'Còn nợ học phí', 'blocking' => true];
        }
        $volume = $this->volume->evaluate($student);
        if ($volume['state'] !== VolumeState::Enough) {
            $issues[] = [
                'code' => self::VOLUME,
                'message' => $volume['state'] === VolumeState::Unset ? 'Chưa chốt định mức đào tạo trong hồ sơ' : implode(', ', $volume['missing']),
                'blocking' => (bool) AppSettings::get('app_exam_block_volume'),
            ];
        }

        return $issues;
    }

    /**
     * @param  string|null  $overrideReason  chỉ admin được xếp khi chưa đủ khối lượng, bắt buộc có lý do
     */
    public function register(ExamEvent $event, Student $student, ?string $overrideReason = null): ExamRegistration
    {
        return DB::transaction(function () use ($event, $student, $overrideReason): ExamRegistration {
            Student::query()->whereKey($student->id)->lockForUpdate()->first();
            $student->unsetRelation('enrollment');
            $all = $this->issues($event, $student);
            $issues = array_filter($all, fn (array $issue): bool => $issue['blocking'] && ! ($overrideReason !== null && $issue['code'] === self::VOLUME));

            if ($issues !== []) {
                throw new ApiException(409, 'exam_not_eligible', "{$student->name} chưa xếp thi được: ".implode('; ', array_column($issues, 'message')).'.');
            }
            $registration = $event->registrations()->create([
                'student_id' => $student->id,
                'override_reason' => in_array(self::VOLUME, array_column($all, 'code'), true) ? $overrideReason : null,
            ]);
            if ($event->status === ExamEventStatus::Approved) {
                $this->announce($event, $student);
            }

            return $registration;
        });
    }

    public function announce(ExamEvent $event, Student $student): void
    {
        $this->notifier->send($student, 'Bạn có lịch thi', "{$event->name}: {$event->starts_at->format('H:i, d/m/Y')} tại {$event->location}.", 'exams');
    }
}
