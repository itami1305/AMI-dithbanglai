<?php

namespace App\Enums;

/**
 * What a school is licensed for: driver training, driving test (exam centre) or both.
 */
enum SchoolType: string
{
    case Training = 'training';
    case ExamCenter = 'exam_center';
    case Both = 'both';

    public function label(): string
    {
        return match ($this) {
            self::Training => 'Cơ sở đào tạo',
            self::ExamCenter => 'Trung tâm sát hạch',
            self::Both => 'Đào tạo và sát hạch',
        };
    }

    public function trains(): bool
    {
        return $this !== self::ExamCenter;
    }

    public function examines(): bool
    {
        return $this !== self::Training;
    }
}
