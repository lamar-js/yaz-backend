<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Series;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Series>
 */
class SeriesFactory extends Factory
{
    public function definition(): array
    {
        return [
            'category_id' => Category::factory(),
            'title' => fake()->sentence(3),
            'description' => fake()->paragraph(),
            'poster' => fake()->imageUrl(),
            'status' => 'ongoing',
        ];
    }
}
