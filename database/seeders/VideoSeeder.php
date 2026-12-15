<?php

namespace Database\Seeders;

use App\Enums\VideoKind;
use App\Models\SiteSetting;
use App\Models\Video;
use Illuminate\Database\Seeder;

/**
 * Starting lists of intro and exam-tip videos. Each list is seeded only while it is empty, so admin edits are kept.
 * A list kept in the old "videos" website setting is moved here and that setting removed.
 */
class VideoSeeder extends Seeder
{
    /** @var array<int, array{title: string, youtube: ?string}> */
    private const INTRO = [
        ['title' => 'Giới thiệu AMI - Như vậy mới là bạn', 'youtube' => null],
        ['title' => 'Một buổi học thực hành lái xe', 'youtube' => null],
        ['title' => 'Chia sẻ của học viên sau ngày thi', 'youtube' => null],
    ];

    /** @var array<int, string> */
    private const TIP = ['Mẹo thi sa hình hạng B', 'Mẹo 120 tình huống mô phỏng'];

    public function run(): void
    {
        $legacy = SiteSetting::find('videos');

        if (! Video::query()->where('kind', VideoKind::Intro->value)->exists()) {
            $videos = is_array($legacy?->value) ? $legacy->value : self::INTRO;
            foreach (array_values(array_filter($videos, fn ($video) => is_array($video) && filled($video['title'] ?? null))) as $index => $video) {
                Video::create([
                    'kind' => VideoKind::Intro,
                    'title' => mb_substr(trim((string) $video['title']), 0, 150),
                    'youtube_url' => is_string($video['youtube'] ?? null) && trim($video['youtube']) !== '' ? trim($video['youtube']) : null,
                    'sort_order' => ($index + 1) * 10,
                    'is_active' => true,
                ]);
            }
        }

        if (! Video::query()->where('kind', VideoKind::Tip->value)->exists()) {
            foreach (self::TIP as $index => $title) {
                Video::create(['kind' => VideoKind::Tip, 'title' => $title, 'youtube_url' => null, 'sort_order' => ($index + 1) * 10, 'is_active' => true]);
            }
        }

        $legacy?->delete();
    }
}
