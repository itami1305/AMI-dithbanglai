<?php

namespace Database\Factories;

use App\Enums\VideoKind;
use App\Models\Video;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Video>
 */
class VideoFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'kind' => VideoKind::Intro,
            'title' => fake()->sentence(4),
            'youtube_url' => 'https://www.youtube.com/watch?v='.fake()->regexify('[A-Za-z0-9_-]{11}'),
            'sort_order' => fake()->numberBetween(0, 100),
            'is_active' => true,
        ];
    }

    public function tip(): static
    {
        return $this->state(['kind' => VideoKind::Tip]);
    }

    /** A video announced without a link yet ("Sắp ra mắt"). */
    public function upcoming(): static
    {
        return $this->state(['youtube_url' => null]);
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }
}
