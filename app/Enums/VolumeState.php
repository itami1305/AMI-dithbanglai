<?php

namespace App\Enums;

/** Mức đạt khối lượng đào tạo, của từng chỉ tiêu hoặc cả hồ sơ. */
enum VolumeState: string
{
    case Enough = 'enough';
    case Unchecked = 'unchecked';
    case Near = 'near';
    case Short = 'short';
    case Unset = 'unset';

    public function label(): string
    {
        return match ($this) {
            self::Enough => 'Đủ',
            self::Unchecked => 'Chờ đối chiếu',
            self::Near => 'Sắp đủ',
            self::Short => 'Chưa đủ',
            self::Unset => 'Chưa chốt định mức',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Enough => 't-ok',
            self::Unchecked, self::Near => 't-w',
            self::Short => 't-r',
            self::Unset => 't-n',
        };
    }
}
