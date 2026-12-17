<?php

namespace App\Enums;

/** Giáo viên điều hành quản lý trường của mình (khóa, giáo viên, thông tin trường) và vẫn dạy được như giáo viên dạy. */
enum TeacherPosition: string
{
    case Instructor = 'instructor';
    case Manager = 'manager';

    public function label(): string
    {
        return match ($this) {
            self::Instructor => 'Giáo viên dạy',
            self::Manager => 'Giáo viên điều hành',
        };
    }
}
