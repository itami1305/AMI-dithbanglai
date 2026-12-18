<?php

namespace App\Services\App;

use App\Enums\BookingStatus;
use App\Enums\TeacherPosition;
use App\Enums\TeacherStatus;
use App\Models\AppAccount;
use App\Models\ExamEvent;
use App\Models\MockExam;
use App\Models\QuestionProgress;
use App\Models\SessionBooking;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\TrainingCourse;
use App\Support\SystemLog;
use Illuminate\Support\Facades\DB;

/**
 * Người dùng tự xóa tài khoản app (bắt buộc với App Store và Google Play).
 * Hồ sơ đào tạo, học phí và kết quả buổi học được giữ lại; nội dung này công bố ở trang /xoa-tai-khoan.
 */
class AccountDeletion
{
    private const REASON = 'Giáo viên đã ngừng dùng ứng dụng';

    public function __construct(private BookingService $bookings, private AppNotifier $notifier) {}

    public function delete(AppAccount $account): void
    {
        DB::transaction(function () use ($account): void {
            $account = AppAccount::query()->with(['student', 'teacher'])->lockForUpdate()->findOrFail($account->id);
            SystemLog::audit('auth.account_deleted', ['guard' => 'app', 'role' => $account->role, 'user_id' => $account->id]);

            // Token gắn kiểu morph nên không tự xóa theo tài khoản; thông báo thì có khóa ngoại cascade.
            $account->tokens()->delete();
            $account->delete();

            if ($account->student) {
                $this->leaveStudent($account->student);
            }
            if ($account->teacher) {
                $this->leaveTeacher($account->teacher->unsetRelation('account'));
            }
        });
    }

    /** Hủy các buổi chưa học, xóa dữ liệu tự ôn; hồ sơ học viên do AMI lập vẫn giữ. */
    private function leaveStudent(Student $student): void
    {
        $upcoming = $student->bookings()->whereIn('status', BookingStatus::ACTIVE)
            ->whereHas('session', fn ($query) => $query->notCancelled()->where('starts_at', '>', now()))
            ->with('session.teacher.account')->lockForUpdate()->get();

        $upcoming->each(function (SessionBooking $booking) use ($student): void {
            $booking->update(['status' => BookingStatus::StudentCancelled, 'status_note' => 'Học viên đã xóa tài khoản app']);
            $this->notifier->send($booking->session->teacher, 'Học viên hủy lịch', "{$student->name}, {$booking->session->timeLabel()}.", 'sessions');
        });

        SystemLog::audit('data.deleted', [
            'model' => 'Student',
            'id' => $student->id,
            'question_progress' => QuestionProgress::query()->where('student_id', $student->id)->delete(),
            'mock_exams' => MockExam::query()->where('student_id', $student->id)->delete(),
        ]);
    }

    /** Hủy ca chưa dạy. Chưa phát sinh dữ liệu đào tạo thì xóa hẳn hồ sơ, ngược lại chỉ giữ họ tên để tra cứu buổi đã dạy. */
    private function leaveTeacher(Teacher $teacher): void
    {
        foreach ($teacher->sessions()->notCancelled()->whereNull('finished_at')->where('starts_at', '>', now())->get() as $session) {
            $this->bookings->cancelSession($session, self::REASON);
        }

        $teacher->sessionTemplates()->get()->each->delete();
        $teacher->daysOff()->get()->each->delete();
        $hasRecords = $teacher->sessions()->whereHas('bookings')->exists()
            || $teacher->reviews()->exists()
            || ExamEvent::query()->where('created_by_teacher_id', $teacher->id)->exists()
            || TrainingCourse::query()->where('created_by_teacher_id', $teacher->id)->exists();

        if (! $hasRecords) {
            $teacher->delete();

            return;
        }

        // Bỏ vai trò điều hành để trường được cấp tài khoản điều hành mới.
        $teacher->update([
            'phone' => '', 'email' => null, 'vehicle_plate' => null, 'vehicle_type' => null, 'training_ground' => null, 'teaching_permit_no' => null, 'teaching_permit_expires_on' => null,
            'position' => TeacherPosition::Instructor, 'status' => TeacherStatus::Rejected, 'status_note' => 'Đã xóa tài khoản app',
            'approved_at' => null, 'approved_by_admin_id' => null, 'reviewed_by_teacher_id' => null,
        ]);
    }
}
