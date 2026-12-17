<?php

namespace App\Enums;

enum ExamEventStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Finished = 'finished';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Chờ duyệt',
            self::Approved => 'Đã duyệt',
            self::Finished => 'Đã thi',
            self::Cancelled => 'Đã hủy',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Approved, self::Finished => 't-ok',
            self::Pending => 't-w',
            self::Cancelled => 't-n',
        };
    }
}
