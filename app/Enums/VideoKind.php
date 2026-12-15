<?php

namespace App\Enums;

/**
 * Which homepage list a video belongs to: the intro player or the exam-tips player (also on /meo-thi).
 */
enum VideoKind: string
{
    case Intro = 'intro';
    case Tip = 'tip';

    /** Name of the list, used in admin headings and the homepage section title. */
    public function label(): string
    {
        return match ($this) {
            self::Intro => 'Video giới thiệu',
            self::Tip => 'Video mẹo thi',
        };
    }

    /** Route-name prefix of the admin screens that manage this list. */
    public function routePrefix(): string
    {
        return match ($this) {
            self::Intro => 'admin.videos.',
            self::Tip => 'admin.tips.videos.',
        };
    }

    /** Admin page that lists this kind of video. */
    public function indexRoute(): string
    {
        return match ($this) {
            self::Intro => route('admin.videos.index'),
            self::Tip => route('admin.tips.index'),
        };
    }
}
