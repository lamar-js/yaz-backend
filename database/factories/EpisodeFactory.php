<?php

namespace Database\Factories;

use App\Models\Episode;
use App\Models\Series;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Episode>
 */
class EpisodeFactory extends Factory
{
    public function definition(): array
    {
        return [
            'series_id' => Series::factory(),
            'title' => fake()->sentence(3),
            'episode_number' => fake()->unique()->numberBetween(1, 100000),
            'youtube_video_id' => fake()->regexify('[A-Za-z0-9_-]{11}'),
            'trailer_video_id' => fake()->regexify('[A-Za-z0-9_-]{11}'),
            'air_date' => null,
        ];
    }

    /**
     * Promo is out, the episode itself airs in the future.
     */
    public function upcoming(): static
    {
        return $this->state(fn () => ['air_date' => now()->addDays(3)]);
    }

    public function released(): static
    {
        return $this->state(fn () => ['air_date' => now()->subDays(7)]);
    }
}
