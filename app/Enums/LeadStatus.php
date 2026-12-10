<?php

namespace App\Enums;

enum LeadStatus: string
{
    case New = 'new';
    case Consulting = 'consulting';
    case Appointment = 'appointment';
    case Won = 'won';
    case Lost = 'lost';

    public function label(): string
    {
        return match ($this) {
            self::New => 'Mới',
            self::Consulting => 'Đang tư vấn',
            self::Appointment => 'Hẹn gặp',
            self::Won => 'Đã chốt',
            self::Lost => 'Thất bại',
        };
    }

    /**
     * CSS class of the admin status tag.
     */
    public function tone(): string
    {
        return match ($this) {
            self::Won => 't-ok',
            self::Lost => 't-r',
            self::Appointment => 't-w',
            default => 't-n',
        };
    }
}
