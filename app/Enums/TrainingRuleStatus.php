<?php

namespace App\Enums;

enum TrainingRuleStatus: string
{
    case Draft = 'draft';
    case Published = 'published';

    public function label(): string
    {
        return $this === self::Draft ? 'Nháp' : 'Đã ban hành';
    }

    public function tone(): string
    {
        return $this === self::Draft ? 't-w' : 't-ok';
    }
}
