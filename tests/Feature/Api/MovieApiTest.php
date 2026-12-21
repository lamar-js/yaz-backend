<?php

namespace Tests\Feature\Api;

use App\Models\Category;
use App\Models\Movie;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MovieApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_lists_movies_newest_first_with_category(): void
    {
        $older = Movie::factory()->create(['created_at' => now()->subDay()]);
        $newer = Movie::factory()->create();

        $this->getJson('/api/movies')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $newer->id)
            ->assertJsonPath('data.0.category.id', $newer->category_id)
            ->assertJsonPath('data.1.id', $older->id);
    }

    public function test_index_filters_by_category_and_limit(): void
    {
        $drama = Category::factory()->create(['slug' => 'drama']);
        Movie::factory()->count(3)->for($drama)->create();
        Movie::factory()->create();

        $this->getJson('/api/movies?category=drama&limit=2')->assertOk()->assertJsonCount(2, 'data');
    }

    public function test_show_returns_movie(): void
    {
        $movie = Movie::factory()->create(['youtube_video_id' => 'movieVideo1']);

        $this->getJson("/api/movies/{$movie->id}")
            ->assertOk()
            ->assertJsonPath('data.title', $movie->title)
            ->assertJsonPath('data.youtube_video_id', 'movieVideo1')
            ->assertJsonPath('data.category.id', $movie->category_id);
    }

    public function test_show_missing_movie_returns_json_404(): void
    {
        $this->getJson('/api/movies/999')->assertNotFound()->assertJsonStructure(['message']);
    }
}
