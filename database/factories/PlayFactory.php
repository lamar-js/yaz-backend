<?php

namespace Database\Factories;

use App\Models\Episode;
use App\Models\Play;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Play>
 */
class PlayFactory extends Factory
{
    public function definition(): array
    {
        return [
            'playable_type' => 'episode',
            'playable_id' => Episode::factory(),
            'user_id' => null,
            'created_at' => now(),
        ];
    }
}
