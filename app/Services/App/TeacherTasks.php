<?php

namespace App\Services\App;

use App\Enums\BookingStatus;
use App\Enums\TeacherPosition;
use App\Enums\TeacherStatus;
use App\Models\Student;
use App\Models\Teacher;
use Illuminate\Support\Collection;

/**
 * Việc giáo viên cần làm, xếp theo mức gấp. Tính từ dữ liệu hiện tại nên xử lý xong thì việc tự mất.
 * Mỗi việc có câu hướng dẫn và đường dẫn mở thẳng màn xử lý.
 */
class TeacherTasks
{
    public function __construct(private SchoolStudents $students) {}

    /** @return list<array{key: string, title: string, detail: string, action: string, link: string, urgent: bool}> */
    public function for(Teacher $teacher): array
    {
        $students = $this->students->all($teacher);

        return array_values(array_filter([
            $this->pendingBookings($teacher),
            $this->unrecorded($teacher),
            ...($teacher->isManager() ? $this->school($teacher, $students) : []),
            $this->theory($students),
            $this->noSessions($teacher),
        ]));
    }

    /** @return array<string, mixed>|null */
    private function pendingBookings(Teacher $teacher): ?array
    {
        $sessions = $teacher->sessions()->notCancelled()->where('starts_at', '>', now())->orderBy('starts_at')
            ->whereHas('bookings', fn ($query) => $query->where('status', BookingStatus::Pending))
            ->withCount(['bookings as waiting' => fn ($query) => $query->where('status', BookingStatus::Pending)])->get();
        $first = $sessions->first();

        return $first ? $this->task('bookings', "{$sessions->sum('waiting')} lượt đặt lịch chờ xác nhận", "Ca gần nhất: {$first->timeLabel()}. Xác nhận để học viên biết chắc lịch học.", 'Xem và xác nhận', "sessions/{$first->id}", true) : null;
    }

    /** @return array<string, mixed>|null */
    private function unrecorded(Teacher $teacher): ?array
    {
        $sessions = $teacher->sessions()->notCancelled()->where('ends_at', '<', now())->orderBy('starts_at')
            ->whereHas('bookings', fn ($query) => $query->where('status', BookingStatus::Confirmed))->get();
        $first = $sessions->first();

        return $first ? $this->task('results', "{$sessions->count()} buổi đã dạy chưa ghi kết quả", "Cũ nhất: {$first->timeLabel()}. Chưa ghi thì học viên chưa được cộng giờ, km.", 'Ghi kết quả', "sessions/{$first->id}", true) : null;
    }

    /**
     * Việc của giáo viên điều hành.
     *
     * @param  Collection<int, Student>  $students
     * @return list<array<string, mixed>|null>
     */
    private function school(Teacher $teacher, Collection $students): array
    {
        $courses = $teacher->school->trainingCourses()->whereNull('program')->whereHas('enrollments', fn ($query) => $query->where('status', 'studying'))
            ->withCount(['enrollments as studying' => fn ($query) => $query->where('status', 'studying')])->orderBy('starts_on')->get();
        $course = $courses->first();
        // Học viên của khóa chưa có hạng đào tạo sẽ tự đủ khi sửa khóa, không nhắc hai lần.
        $incomplete = $students->reject(fn (Student $student): bool => $courses->contains('id', $student->enrollment->training_course_id))
            ->filter(fn (Student $student): bool => $this->students->missing($student->enrollment) !== []);
        $needsCourse = $students->contains(fn (Student $student): bool => $student->enrollment->training_course_id === null);
        $waiting = Teacher::query()->where('exam_school_id', $teacher->exam_school_id)->where('position', TeacherPosition::Instructor)->where('status', TeacherStatus::Pending)->count();

        return [
            $needsCourse && ! $teacher->school->trainingCourses()->where('is_open', true)->exists()
                ? $this->task('open_course', 'Trường chưa có khóa đang nhận học viên', 'Tạo khóa trước, sau đó xếp học viên vào khóa.', 'Tạo khóa', 'school/courses/new', true) : null,
            $course ? $this->task('course_program', "Khóa {$course->code} chưa chọn hạng đào tạo", "{$course->studying} học viên chưa thấy số giờ lý thuyết phải học. Chọn Hạng đào tạo, điền ô còn thiếu rồi lưu; học viên trong khóa được cập nhật theo.", 'Chọn hạng đào tạo', "school/courses/{$course->id}", true) : null,
            $incomplete->isEmpty() ? null : $this->task('student_setup', "{$incomplete->count()} học viên chưa đủ thông tin ghi danh", $this->names($incomplete).'. Chọn khóa và chương trình để học viên có định mức giờ học.', 'Bổ sung ngay', 'school/students', true),
            $waiting > 0 ? $this->task('teachers', "{$waiting} giáo viên chờ duyệt", 'Chưa duyệt thì giáo viên chưa khai ca dạy được.', 'Xem và duyệt', 'school/teachers', false) : null,
        ];
    }

    /**
     * @param  Collection<int, Student>  $students
     * @return array<string, mixed>|null
     */
    private function theory(Collection $students): ?array
    {
        $waiting = $students->filter(fn (Student $student): bool => $this->students->candidate($student)['needs_theory']);

        return $waiting->isEmpty() ? null : $this->task('theory', "{$waiting->count()} học viên chưa có lịch học lý thuyết", $this->names($waiting).'. Chọn ngày, giờ; học viên được xếp sẵn vào lớp và nhận thông báo.', 'Xếp lớp lý thuyết', 'sessions/new?type=theory', false);
    }

    /** @return array<string, mixed>|null */
    private function noSessions(Teacher $teacher): ?array
    {
        return $teacher->sessions()->notCancelled()->where('starts_at', '>', now())->exists() ? null
            : $this->task('sessions', 'Bạn chưa có ca dạy nào sắp tới', 'Học viên chỉ đặt được ca bạn đã khai. Khai ca để nhận lịch hoặc tự xếp học viên vào ca.', 'Khai ca mới', 'sessions/new', false);
    }

    /** @param Collection<int, Student> $students */
    private function names(Collection $students): string
    {
        $rest = $students->count() - 3;

        return $students->take(3)->pluck('name')->implode(', ').($rest > 0 ? " và {$rest} người khác" : '');
    }

    /** @return array{key: string, title: string, detail: string, action: string, link: string, urgent: bool} */
    private function task(string $key, string $title, string $detail, string $action, string $link, bool $urgent): array
    {
        return compact('key', 'title', 'detail', 'action', 'link', 'urgent');
    }
}
