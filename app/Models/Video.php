<?php

namespace App\Models;

use App\Enums\VideoKind;
use App\Models\Concerns\Auditable;
use Database\Factories\VideoFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * A YouTube video of a homepage player (intro or exam tips). Without a link it is listed as "Sắp ra mắt".
 */
class Video extends Model
{
    /** @use HasFactory<VideoFactory> */
    use Auditable, HasFactory;

    /** Placeholder image for a video that has no YouTube link yet. */
    public const PLACEHOLDER_IMAGE = 'images/hero-640.webp';

    protected $fillable = ['kind', 'title', 'youtube_url', 'sort_order', 'is_active'];

    protected function casts(): array
    {
        return ['kind' => VideoKind::class, 'sort_order' => 'integer', 'is_active' => 'boolean'];
    }

    /**
     * Videos of one list in display order (admin list).
     *
     * @param  Builder<Video>  $query
     */
    public function scopeOfKind(Builder $query, VideoKind $kind): void
    {
        $query->where('kind', $kind->value)->orderBy('sort_order')->orderBy('id');
    }

    /**
     * Active videos of one list in display order (website).
     *
     * @param  Builder<Video>  $query
     */
    public function scopeShown(Builder $query, VideoKind $kind): void
    {
        $query->ofKind($kind)->where('is_active', true);
    }

    /**
     * The 11-character video ID in a YouTube link (watch, youtu.be, embed, shorts, live) or a bare ID; null when none.
     */
    public static function parseYoutubeId(?string $value): ?string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }
        if (preg_match('~^[A-Za-z0-9_-]{11}$~', $value)) {
            return $value;
        }
        if (preg_match('~^(?:https?://)?(?:(?:www\.|m\.)?youtube(?:-nocookie)?\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/|live/)|youtu\.be/)([A-Za-z0-9_-]{11})(?:[?&#/].*)?$~i', $value, $m)) {
            return $m[1];
        }

        return null;
    }

    public function youtubeId(): ?string
    {
        return self::parseYoutubeId($this->youtube_url);
    }

    public function thumbnailUrl(): string
    {
        $id = $this->youtubeId();

        return $id ? "https://i.ytimg.com/vi/{$id}/hqdefault.jpg" : asset(self::PLACEHOLDER_IMAGE);
    }
}
