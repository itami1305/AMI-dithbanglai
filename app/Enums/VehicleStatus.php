<?php

namespace App\Enums;

enum VehicleStatus: string
{
    case Active = 'active';
    case Maintenance = 'maintenance';
    case Retired = 'retired';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Đang dùng',
            self::Maintenance => 'Bảo dưỡng',
            self::Retired => 'Ngừng dùng',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Active => 't-ok',
            self::Maintenance => 't-w',
            self::Retired => 't-n',
        };
    }
}
