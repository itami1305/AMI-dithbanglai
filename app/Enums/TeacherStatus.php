<?php

namespace App\Enums;

enum TeacherStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Chờ duyệt',
            self::Approved => 'Đã duyệt',
            self::Rejected => 'Từ chối',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Approved => 't-ok',
            self::Rejected => 't-r',
            self::Pending => 't-w',
        };
    }
}
