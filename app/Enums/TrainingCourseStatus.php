<?php

namespace App\Enums;

enum TrainingCourseStatus: string
{
    case Draft = 'draft';
    case Upcoming = 'upcoming';
    case Studying = 'studying';
    case Finished = 'finished';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Nháp',
            self::Upcoming => 'Sắp khai giảng',
            self::Studying => 'Đang học',
            self::Finished => 'Đã kết thúc',
            self::Cancelled => 'Đã hủy',
        };
    }

    /** Khóa nháp, đã kết thúc hoặc đã hủy thì không nhận thêm học viên. */
    public function acceptsStudents(): bool
    {
        return in_array($this, [self::Upcoming, self::Studying], true);
    }
}
