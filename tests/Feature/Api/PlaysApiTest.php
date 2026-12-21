<?php

namespace Tests\Feature\Api;

use App\Models\Episode;
use App\Models\Movie;
use App\Models\Play;
use App\Models\Series;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlaysApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_records_a_play_for_a_released_episode_and_movie(): void
    {
        $episode = Episode::factory()->released()->create();
        $movie = Movie::factory()->create();

        $this->postJson('/api/plays', ['type' => 'episode', 'id' => $episode->id])->assertCreated();
        $this->postJson('/api/plays', ['type' => 'movie', 'id' => $movie->id])->assertCreated();

        $this->assertSame(1, Play::where('playable_type', 'episode')->where('playable_id', $episode->id)->count());
        $this->assertSame(2, Play::count());
    }

    public function test_rejects_upcoming_episode_unknown_type_and_missing_id(): void
    {
        $upcoming = Episode::factory()->upcoming()->create();

        $this->postJson('/api/plays', ['type' => 'episode', 'id' => $upcoming->id])->assertUnprocessable();
        $this->postJson('/api/plays', ['type' => 'user', 'id' => 1])->assertUnprocessable()->assertJsonValidationErrors('type');
        $this->postJson('/api/plays', ['type' => 'movie', 'id' => 999])->assertUnprocessable()->assertJsonValidationErrors('id');
        $this->assertSame(0, Play::count());
    }

    public function test_trending_series_orders_by_plays_in_the_last_7_days(): void
    {
        $quiet = Series::factory()->create();
        $popular = Series::factory()->create(['created_at' => now()->subMonth()]);
        $popularEpisode = Episode::factory()->for($popular)->released()->create();
        $quietEpisode = Episode::factory()->for($quiet)->released()->create();

        Play::factory()->count(3)->for($popularEpisode, 'playable')->create();
        Play::factory()->for($quietEpisode, 'playable')->create();
        Play::factory()->count(5)->for($quietEpisode, 'playable')->create(['created_at' => now()->subDays(8)]);

        $this->getJson('/api/series?sort=trending')
            ->assertOk()
            ->assertJsonPath('data.0.id', $popular->id)
            ->assertJsonPath('data.1.id', $quiet->id);
    }

    public function test_trending_movies_order_by_plays(): void
    {
        $quiet = Movie::factory()->create();
        $popular = Movie::factory()->create(['created_at' => now()->subMonth()]);
        Play::factory()->count(2)->for($popular, 'playable')->create();

        $this->getJson('/api/movies?sort=trending')->assertJsonPath('data.0.id', $popular->id)->assertJsonPath('data.1.id', $quiet->id);
    }

    public function test_invalid_sort_returns_422(): void
    {
        $this->getJson('/api/series?sort=random')->assertUnprocessable()->assertJsonValidationErrors('sort');
    }
}
