<?php

namespace App\Enums;

enum BookingStatus: string
{
    case Pending = 'pending';
    case Confirmed = 'confirmed';
    case StudentCancelled = 'student_cancelled';
    case TeacherCancelled = 'teacher_cancelled';
    case Completed = 'completed';
    case Absent = 'absent';

    /** Các trạng thái còn giữ chỗ trong ca và tính vào định mức buổi. */
    public const HOLDING = [self::Pending, self::Confirmed, self::Completed, self::Absent];

    /** Các trạng thái của buổi chưa học. */
    public const ACTIVE = [self::Pending, self::Confirmed];

    /** Các trạng thái giáo viên được ghi kết quả. */
    public const RECORDABLE = [self::Confirmed, self::Completed, self::Absent];

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Chờ xác nhận',
            self::Confirmed => 'Đã xác nhận',
            self::StudentCancelled => 'Học viên hủy',
            self::TeacherCancelled => 'Giáo viên hủy',
            self::Completed => 'Hoàn tất',
            self::Absent => 'Vắng mặt',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Confirmed, self::Completed => 't-ok',
            self::Pending, self::Absent => 't-w',
            default => 't-n',
        };
    }
}
