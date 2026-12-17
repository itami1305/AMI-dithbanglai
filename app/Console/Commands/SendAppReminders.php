<?php

namespace App\Console\Commands;

use App\Enums\BookingStatus;
use App\Enums\ExamEventStatus;
use App\Enums\TrainingType;
use App\Models\ExamRegistration;
use App\Models\SessionBooking;
use App\Services\App\AppNotifier;
use App\Support\SystemLog;
use Illuminate\Console\Command;
use Throwable;

/** Nhắc buổi học trong 24 giờ tới và kỳ thi còn 7, 3, 1 ngày. Chạy lại không gửi trùng. */
class SendAppReminders extends Command
{
    protected $signature = 'app:send-reminders';

    protected $description = 'Gửi thông báo nhắc lịch học và lịch thi trong app';

    /** Các mốc nhắc thi, từ gần đến xa. */
    private const EXAM_DAYS = [1, 3, 7];

    public function handle(AppNotifier $notifier): int
    {
        $sent = $failed = 0;
        $run = function (callable $send) use (&$sent, &$failed): void {
            try {
                $send();
                $sent++;
            } catch (Throwable $e) {
                $failed++;
                SystemLog::exception($e, 'gửi nhắc lịch trong app');
            }
        };

        $bookings = SessionBooking::query()->where('status', BookingStatus::Confirmed)->whereNull('reminded_at')
            ->whereHas('session', fn ($query) => $query->notCancelled()->whereBetween('starts_at', [now(), now()->addDay()]))
            ->with(['session', 'student.account'])->get();
        foreach ($bookings as $booking) {
            $run(function () use ($booking, $notifier): void {
                $booking->update(['reminded_at' => now()]);
                $notifier->send($booking->student, $booking->session->type === TrainingType::Theory ? 'Nhắc lịch học lý thuyết' : 'Nhắc lịch tập xe', "{$booking->session->timeLabel()} tại {$booking->session->location}.", "bookings/{$booking->id}");
            });
        }

        $registrations = ExamRegistration::query()
            ->whereHas('event', fn ($query) => $query->where('status', ExamEventStatus::Approved)->whereBetween('starts_at', [now(), now()->addDays(max(self::EXAM_DAYS))->endOfDay()]))
            ->with(['event', 'student.account'])->get();
        foreach ($registrations as $registration) {
            $left = (int) today()->diffInDays($registration->event->starts_at->copy()->startOfDay());
            $mark = collect(self::EXAM_DAYS)->first(fn (int $days): bool => $left <= $days);
            if ($mark === null || ($registration->last_reminder_days !== null && $registration->last_reminder_days <= $mark)) {
                continue;
            }
            $run(function () use ($registration, $mark, $left, $notifier): void {
                $registration->update(['last_reminder_days' => $mark]);
                $when = $left === 0 ? 'hôm nay' : "còn {$left} ngày";
                $notifier->send($registration->student, 'Nhắc lịch thi', "{$registration->event->name} {$when}: {$registration->event->starts_at->format('H:i, d/m/Y')} tại {$registration->event->location}. Nhớ mang CCCD bản gốc và giấy khám sức khỏe còn hạn.", 'exams');
            });
        }

        $this->info("Đã gửi {$sent} nhắc lịch, lỗi {$failed}.");

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }
}
