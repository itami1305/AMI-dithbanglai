<?php

namespace App\Enums;

enum TrainingType: string
{
    case Yard = 'yard';
    case Road = 'road';
    case Cabin = 'cabin';
    case Theory = 'theory';

    public function label(): string
    {
        return match ($this) {
            self::Yard => 'Sa hình',
            self::Road => 'Đường trường',
            self::Cabin => 'Cabin',
            self::Theory => 'Lý thuyết',
        };
    }

    /** Buổi có chạy xe nên phải ghi km; lý thuyết và cabin thì không. */
    public function hasDistance(): bool
    {
        return $this === self::Yard || $this === self::Road;
    }

    /** Số học viên tối đa một ca. */
    public function maxSeats(): int
    {
        return $this === self::Theory ? 100 : 5;
    }
}
