<?php

namespace App\Services\App;

use App\Enums\BookingStatus;
use App\Enums\TeacherStatus;
use App\Enums\TrainingType;
use App\Exceptions\ApiException;
use App\Models\BookingResult;
use App\Models\SessionBooking;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\TrainingSession;
use App\Support\ValidationMessages;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

/**
 * Đặt ca, xác nhận, hủy và ghi kết quả. Mọi thao tác tranh chấp khóa dòng trong transaction.
 */
class BookingService
{
    public function __construct(private AppNotifier $notifier, private TrainingVolume $volume, private SchoolStudents $students) {}

    public function book(Student $student, int $sessionId): SessionBooking
    {
        return DB::transaction(function () use ($student, $sessionId): SessionBooking {
            // Khóa học viên trước (định mức, trùng giờ) rồi khóa ca (số chỗ); luôn cùng thứ tự để không deadlock.
            Student::query()->whereKey($student->id)->lockForUpdate()->first();
            $session = TrainingSession::query()->with('teacher.account')->lockForUpdate()->find($sessionId)
                ?? throw new ApiException(404, 'session_not_found', 'Ca học này không còn nữa.');
            $enrollment = $student->enrollment;

            if ($enrollment?->status !== 'studying') {
                throw new ApiException(409, 'not_enrolled', 'Bạn chưa được ghi danh vào khóa đang học nên chưa đặt lịch được. Vui lòng liên hệ AMI.');
            }
            if ($session->teacher->exam_school_id !== $enrollment->exam_school_id || $session->teacher->status !== TeacherStatus::Approved) {
                throw new ApiException(403, 'session_not_allowed', 'Ca này không thuộc trường bạn đang học.');
            }
            if ($session->state() !== 'upcoming') {
                throw new ApiException(409, 'session_closed', 'Ca này đã bắt đầu hoặc đã bị hủy.');
            }

            $active = $student->bookings()->whereIn('status', BookingStatus::ACTIVE);
            if ((clone $active)->where('training_session_id', $session->id)->exists()) {
                throw new ApiException(409, 'already_booked', 'Bạn đã đặt ca này rồi.');
            }
            if ((clone $active)->whereHas('session', fn ($query) => $query->notCancelled()->overlapping($session->starts_at, $session->ends_at))->exists()) {
                throw new ApiException(409, 'time_conflict', 'Bạn đã có buổi học khác trùng giờ này.');
            }
            if ($this->quotaReached($student, $session)) {
                throw new ApiException(409, 'quota_reached', "Bạn đã dùng hết {$enrollment->session_quota} buổi trong gói học.");
            }
            if ($session->holdingBookings()->count() >= $session->capacity) {
                throw new ApiException(409, 'session_full', 'Ca này vừa đủ người. Vui lòng chọn giờ khác.');
            }

            $booking = $session->bookings()->create(['student_id' => $student->id]);
            $this->notifier->send($session->teacher, 'Học viên đặt lịch mới', "{$student->name}, {$session->timeLabel()}. Hãy xác nhận.", "bookings/{$booking->id}");

            return $booking;
        });
    }

    /**
     * Giáo viên tự xếp học viên vào ca, không phải chờ đặt. Một người không xếp được thì cả nhóm dừng, báo tên và lý do.
     *
     * @param  list<int>  $studentIds
     */
    public function assign(Teacher $teacher, TrainingSession $session, array $studentIds): int
    {
        return DB::transaction(function () use ($teacher, $session, $studentIds): int {
            // Cùng thứ tự khóa với book(): học viên trước, ca sau.
            $allowed = $this->students->query($teacher)->whereKey($studentIds)->pluck('id');
            $students = Student::query()->whereKey($allowed)->with(['enrollment', 'account'])->orderBy('id')->lockForUpdate()->get();
            $session = TrainingSession::query()->lockForUpdate()->findOrFail($session->id);
            if ($session->state() !== 'upcoming') {
                throw new ApiException(409, 'session_closed', 'Ca này đã bắt đầu hoặc đã bị hủy.');
            }
            if ($students->count() !== count(array_unique($studentIds))) {
                $this->refuse('Có học viên không còn học tại trường hoặc không thuộc hạng bạn dạy. Hãy tải lại danh sách.');
            }

            $already = $session->holdingBookings()->pluck('student_id');
            $students = $students->whereNotIn('id', $already);
            $issues = $students->map(fn (Student $student): ?string => match (true) {
                $student->bookings()->whereIn('status', BookingStatus::ACTIVE)->whereHas('session', fn ($query) => $query->notCancelled()->overlapping($session->starts_at, $session->ends_at))->exists() => "{$student->name} đã có buổi khác trùng giờ",
                $this->quotaReached($student, $session) => "{$student->name} đã dùng hết số buổi trong gói",
                default => null,
            })->filter();
            if ($issues->isNotEmpty()) {
                $this->refuse($issues->implode('; ').'. Bỏ chọn rồi lưu lại.');
            }
            $needed = $already->count() + $students->count();
            if ($needed > $session->type->maxSeats()) {
                $this->refuse("Ca {$session->type->label()} tối đa {$session->type->maxSeats()} học viên.");
            }
            if ($needed > $session->capacity) {
                $session->update(['capacity' => $needed]);
            }
            foreach ($students as $student) {
                $booking = $session->bookings()->create(['student_id' => $student->id, 'status' => BookingStatus::Confirmed]);
                $this->notifier->send($student, 'Bạn có lịch học mới', "{$session->type->label()}, {$session->timeLabel()} tại {$session->location}.", "bookings/{$booking->id}");
            }

            return $students->count();
        });
    }

    /**
     * Điểm danh một lần cho cả lớp lý thuyết hoặc cabin. Chỉ ghi cho người chưa có kết quả.
     *
     * @param  list<int>  $absent  mã lượt đặt của người vắng
     */
    public function attendance(TrainingSession $session, float $hours, array $absent, ?string $comment): int
    {
        if ($session->type->hasDistance()) {
            throw new ApiException(409, 'attendance_not_allowed', 'Buổi chạy xe phải ghi giờ và km cho từng học viên.');
        }

        return DB::transaction(function () use ($session, $hours, $absent, $comment): int {
            $bookings = $session->bookings()->where('status', BookingStatus::Confirmed)->get();
            if ($bookings->isEmpty()) {
                throw new ApiException(409, 'attendance_done', 'Lớp này không còn học viên nào chờ điểm danh.');
            }
            $bookings->each(fn (SessionBooking $booking) => $this->record($booking, ['present' => ! in_array($booking->id, $absent, true), 'hours' => $hours, 'comment' => $comment]));

            return $bookings->count();
        });
    }

    /**
     * Điểm danh cả lớp từ dữ liệu form, cùng luật nhập cho app và trang web.
     *
     * @param  array<string, mixed>  $input
     */
    public function attendFrom(TrainingSession $session, array $input): int
    {
        $data = Validator::make($input, [
            'hours' => ['required', 'numeric', 'gt:0', 'max:24'],
            'absent' => ['present', 'array'],
            'absent.*' => ['integer'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ], ValidationMessages::ALL, ['hours' => 'giờ học', 'absent' => 'học viên vắng', 'absent.*' => 'học viên vắng', 'comment' => 'nhận xét'])->validate();

        return $this->attendance($session, (float) $data['hours'], array_map(intval(...), $data['absent']), $data['comment'] ?? null);
    }

    public function cancelByStudent(SessionBooking $booking): SessionBooking
    {
        return DB::transaction(function () use ($booking): SessionBooking {
            $booking = $this->lock($booking);
            $session = $booking->session;

            if (! in_array($booking->status, BookingStatus::ACTIVE, true)) {
                throw new ApiException(409, 'booking_not_active', 'Lượt đặt này không còn hủy được.');
            }
            if (now()->greaterThan($session->starts_at->copy()->subHours($session->cancel_hours))) {
                throw new ApiException(409, 'cancel_too_late', "Chỉ hủy được trước giờ học ít nhất {$session->cancel_hours} giờ. Vui lòng gọi AMI.");
            }
            $booking->update(['status' => BookingStatus::StudentCancelled]);
            $this->notifier->send($session->teacher, 'Học viên hủy lịch', "{$booking->student->name}, {$session->timeLabel()}.", 'sessions');

            return $booking;
        });
    }

    public function confirm(SessionBooking $booking): SessionBooking
    {
        return DB::transaction(function () use ($booking): SessionBooking {
            $booking = $this->lock($booking);
            $this->assertPending($booking);
            $booking->update(['status' => BookingStatus::Confirmed]);
            $this->notifier->send($booking->student, 'Lịch tập xe đã được xác nhận', "{$booking->session->timeLabel()} tại {$booking->session->location}.", "bookings/{$booking->id}");

            return $booking;
        });
    }

    public function reject(SessionBooking $booking, string $reason): SessionBooking
    {
        return DB::transaction(function () use ($booking, $reason): SessionBooking {
            $booking = $this->lock($booking);
            $this->assertPending($booking);
            $booking->update(['status' => BookingStatus::TeacherCancelled, 'status_note' => $reason]);
            $this->notifier->send($booking->student, 'Lịch tập xe chưa được nhận', "{$booking->session->timeLabel()}. Lý do: {$reason}. Vui lòng đặt giờ khác.", 'booking');

            return $booking;
        });
    }

    /** Hủy ca: mọi lượt đặt chưa học bị hủy theo và học viên được báo đặt lại. */
    public function cancelSession(TrainingSession $session, string $reason): TrainingSession
    {
        return DB::transaction(function () use ($session, $reason): TrainingSession {
            $session = TrainingSession::query()->lockForUpdate()->findOrFail($session->id);
            if ($session->state() !== 'upcoming') {
                throw new ApiException(409, 'session_closed', 'Chỉ hủy được ca chưa bắt đầu.');
            }
            $session->update(['cancelled_at' => now()]);
            foreach ($session->bookings()->whereIn('status', BookingStatus::ACTIVE)->with('student.account')->get() as $booking) {
                $booking->update(['status' => BookingStatus::TeacherCancelled, 'status_note' => $reason]);
                $this->notifier->send($booking->student, 'Ca học bị hủy', "{$session->timeLabel()}. Lý do: {$reason}. Vui lòng đặt giờ khác.", 'booking');
            }

            return $session;
        });
    }

    /**
     * Ghi hoặc sửa kết quả: luôn thêm bản mới, bản cũ được giữ.
     *
     * @param  array{present: bool, hours?: float|null, km?: float|null, comment?: string|null, edit_reason?: string|null, confirm_abnormal?: bool|null}  $data
     */
    public function record(SessionBooking $booking, array $data): BookingResult
    {
        return DB::transaction(function () use ($booking, $data): BookingResult {
            $booking = $this->lock($booking);
            $session = $booking->session;

            if ($session->cancelled_at !== null || ! in_array($booking->status, BookingStatus::RECORDABLE, true)) {
                throw new ApiException(409, 'booking_not_recordable', 'Chỉ ghi kết quả cho lượt đặt đã xác nhận.');
            }
            if ($session->starts_at->isFuture()) {
                throw new ApiException(409, 'session_not_started', 'Ghi được kết quả từ '.$session->starts_at->format('H:i, d/m/Y').'.');
            }
            $version = (int) $booking->results()->max('version');
            if ($version > 0 && blank($data['edit_reason'] ?? null)) {
                throw new ApiException(422, 'validation_failed', 'Cần nhập lý do sửa.', ['edit_reason' => ['Cần nhập lý do sửa.']]);
            }

            $present = (bool) $data['present'];
            $distance = $session->type->hasDistance();
            if ($present && $distance && ! isset($data['km'])) {
                throw new ApiException(422, 'validation_failed', 'Cần nhập số km.', ['km' => ['Cần nhập số km.']]);
            }
            $abnormal = $present ? $this->volume->abnormal($booking, (float) $data['hours'], (float) ($data['km'] ?? 0)) : [];
            if ($abnormal !== [] && ! ($data['confirm_abnormal'] ?? false)) {
                throw new ApiException(422, 'abnormal_result', 'Số liệu bất thường, cần kiểm tra lại trước khi lưu.', ['confirm_abnormal' => [implode(' ', $abnormal)]]);
            }
            $result = $booking->results()->create([
                'version' => $version + 1,
                'present' => $present,
                'hours' => $present ? $data['hours'] : null,
                'km' => $present && $distance ? $data['km'] : null,
                'comment' => $data['comment'] ?? null,
                'edit_reason' => $version > 0 ? $data['edit_reason'] : null,
            ]);
            $booking->update(['status' => $present ? BookingStatus::Completed : BookingStatus::Absent]);

            // Đã ghi đủ kết quả cho mọi học viên thì ca cũng kết thúc.
            if ($session->finished_at === null && ! $session->bookings()->where('status', BookingStatus::Confirmed)->exists()) {
                $session->update(['finished_at' => now()]);
            }
            if ($version === 0) {
                $present
                    ? $this->notifier->send($booking->student, 'Mời bạn đánh giá buổi học', "Buổi học {$session->timeLabel()} đã có kết quả.", "bookings/{$booking->id}")
                    : $this->notifier->send($booking->student, 'Bạn được ghi nhận vắng mặt', "Buổi học {$session->timeLabel()}. Nếu không đúng, hãy liên hệ AMI.", "bookings/{$booking->id}");
            }

            return $result;
        });
    }

    /**
     * Ghi kết quả từ dữ liệu form, cùng luật nhập cho app và trang web.
     *
     * @param  array<string, mixed>  $input
     */
    public function recordFrom(SessionBooking $booking, array $input): BookingResult
    {
        return $this->record($booking, Validator::make($input, [
            'present' => ['required', 'boolean'],
            'hours' => ['nullable', 'required_if_accepted:present', 'numeric', 'gt:0', 'max:24'],
            'km' => ['nullable', 'numeric', 'min:0', 'max:2000'],
            'comment' => ['nullable', 'string', 'max:1000'],
            'edit_reason' => ['nullable', 'string', 'max:255'],
            'confirm_abnormal' => ['nullable', 'boolean'],
        ], ValidationMessages::ALL, ['present' => 'điểm danh', 'hours' => 'giờ học', 'km' => 'số km', 'comment' => 'nhận xét', 'edit_reason' => 'lý do sửa'])->validate());
    }

    /** Ca của giáo viên trùng giờ với khoảng đã cho. */
    public function teacherHasOverlap(Teacher $teacher, \DateTimeInterface $from, \DateTimeInterface $to): bool
    {
        return $teacher->sessions()->notCancelled()->overlapping($from, $to)->exists();
    }

    /** Buổi lý thuyết không trừ vào số buổi thực hành của gói. */
    private function quotaReached(Student $student, TrainingSession $session): bool
    {
        $quota = $student->enrollment?->session_quota;

        return $quota !== null && $session->type !== TrainingType::Theory
            && $student->bookings()->whereIn('status', BookingStatus::HOLDING)->whereHas('session', fn ($query) => $query->where('type', '!=', TrainingType::Theory))->count() >= $quota;
    }

    private function refuse(string $message): never
    {
        throw new ApiException(422, 'validation_failed', $message, ['student_ids' => [$message]]);
    }

    private function lock(SessionBooking $booking): SessionBooking
    {
        return SessionBooking::query()->with(['session.teacher.account', 'student.account'])->lockForUpdate()->findOrFail($booking->id);
    }

    private function assertPending(SessionBooking $booking): void
    {
        if ($booking->status !== BookingStatus::Pending) {
            throw new ApiException(409, 'booking_not_pending', 'Lượt đặt này đã được xử lý: '.mb_strtolower($booking->status->label()).'.');
        }
        if ($booking->session->state() !== 'upcoming') {
            throw new ApiException(409, 'session_closed', 'Ca này đã bắt đầu hoặc đã bị hủy.');
        }
    }
}
