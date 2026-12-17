<?php

namespace App\Services\App;

use App\Enums\TeacherPosition;
use App\Enums\TeacherStatus;
use App\Exceptions\ApiException;
use App\Models\AdminUser;
use App\Models\Teacher;

/** Duyệt hoặc từ chối giáo viên, dùng chung cho admin và giáo viên điều hành. */
class TeacherApproval
{
    public function __construct(private AppNotifier $notifier) {}

    public function decide(Teacher $teacher, AdminUser|Teacher $reviewer, TeacherStatus $status, ?string $note = null): void
    {
        $byManager = $reviewer instanceof Teacher;
        if ($byManager) {
            $this->assertManagerMay($reviewer, $teacher);
        }
        $approved = $status === TeacherStatus::Approved;
        $teacher->update([
            'status' => $status,
            'status_note' => $approved ? null : $note,
            'approved_at' => $approved ? now() : null,
            'approved_by_admin_id' => $approved && ! $byManager ? $reviewer->id : null,
            'reviewed_by_teacher_id' => $byManager ? $reviewer->id : null,
        ]);
        $this->notifier->send($teacher, $approved ? 'Tài khoản đã được duyệt' : 'Tài khoản chưa được duyệt', $approved ? 'Bạn có thể khai ca dạy ngay bây giờ.' : (string) $note, 'profile');
    }

    public function managerMay(Teacher $manager, Teacher $teacher): bool
    {
        return $manager->isManager() && $manager->isApproved()
            && $teacher->exam_school_id === $manager->exam_school_id
            && $teacher->position === TeacherPosition::Instructor
            && ! $this->rejectedByAdmin($teacher);
    }

    /** Báo giáo viên điều hành của trường có người mới chờ duyệt. */
    public function announce(Teacher $teacher): void
    {
        Teacher::query()->with('account')->where('exam_school_id', $teacher->exam_school_id)
            ->where('position', TeacherPosition::Manager)->where('status', TeacherStatus::Approved)->get()
            ->each(fn (Teacher $manager) => $this->notifier->send($manager, 'Giáo viên mới chờ duyệt', "{$teacher->name} vừa đăng ký dạy tại trường.", 'school/teachers'));
    }

    private function assertManagerMay(Teacher $manager, Teacher $teacher): void
    {
        if ($this->managerMay($manager, $teacher)) {
            return;
        }
        throw $this->rejectedByAdmin($teacher)
            ? new ApiException(409, 'rejected_by_admin', 'AMI đã từ chối giáo viên này. Vui lòng liên hệ AMI nếu cần duyệt lại.')
            : new ApiException(403, 'forbidden', 'Bạn chỉ duyệt được giáo viên dạy của trường mình.');
    }

    private function rejectedByAdmin(Teacher $teacher): bool
    {
        return $teacher->status === TeacherStatus::Rejected && $teacher->reviewed_by_teacher_id === null;
    }
}
