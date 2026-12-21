<?php

namespace Tests\Feature\Api;

use App\Models\Episode;
use App\Models\Movie;
use App\Models\Play;
use App\Models\Series;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomeApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_returns_home_sections(): void
    {
        $featured = Series::factory()->create(['is_featured' => true]);
        Series::factory()->count(2)->create(['is_featured' => false]);
        Movie::factory()->count(2)->create();
        $promo = Episode::factory()->for($featured)->upcoming()->create();

        $this->getJson('/api/home')
            ->assertOk()
            ->assertJsonCount(1, 'data.featured')
            ->assertJsonPath('data.featured.0.id', $featured->id)
            ->assertJsonPath('data.featured.0.category.id', $featured->category_id)
            ->assertJsonCount(3, 'data.trending')
            ->assertJsonCount(3, 'data.new_series')
            ->assertJsonCount(2, 'data.movies')
            ->assertJsonCount(1, 'data.promos')
            ->assertJsonPath('data.promos.0.id', $promo->id)
            ->assertJsonPath('data.promos.0.series.id', $featured->id);
    }

    public function test_empty_database_returns_empty_sections(): void
    {
        $this->getJson('/api/home')
            ->assertOk()
            ->assertExactJson(['data' => ['featured' => [], 'trending' => [], 'new_series' => [], 'latest_episodes' => [], 'movies' => [], 'promos' => []]]);
    }

    public function test_featured_is_ordered_by_plays_this_week(): void
    {
        $newest = Series::factory()->create(['is_featured' => true]);
        $popular = Series::factory()->create(['is_featured' => true, 'created_at' => now()->subMonth()]);
        Play::factory()->count(2)->for(Episode::factory()->for($popular)->released(), 'playable')->create();

        $this->getJson('/api/home')
            ->assertJsonPath('data.featured.0.id', $popular->id)
            ->assertJsonPath('data.featured.1.id', $newest->id);
    }

    public function test_latest_episodes_show_each_series_newest_playable_episode(): void
    {
        $first = Series::factory()->create();
        $second = Series::factory()->create();
        $silent = Series::factory()->create();
        Episode::factory()->for($first)->create(['air_date' => now()->subDays(5)]);
        $firstNewest = Episode::factory()->for($first)->create(['air_date' => now()->subDay()]);
        Episode::factory()->for($first)->upcoming()->create();
        $secondNewest = Episode::factory()->for($second)->create(['air_date' => now()->subDays(3)]);
        // No video yet: playing it would only show «الفيديو غير متوفر».
        Episode::factory()->for($silent)->create(['air_date' => now()->subHour(), 'youtube_video_id' => null]);

        $this->getJson('/api/home')
            ->assertOk()
            ->assertJsonCount(2, 'data.latest_episodes')
            ->assertJsonPath('data.latest_episodes.0.id', $firstNewest->id)
            ->assertJsonPath('data.latest_episodes.0.series.id', $first->id)
            ->assertJsonPath('data.latest_episodes.0.series.title', $first->title)
            ->assertJsonPath('data.latest_episodes.1.id', $secondNewest->id);
    }

    public function test_latest_episodes_are_capped_at_twelve(): void
    {
        Series::factory()->count(14)->create()->each(
            fn (Series $series, int $i) => Episode::factory()->for($series)->create(['air_date' => now()->subHours($i + 1)])
        );

        $this->getJson('/api/home')->assertJsonCount(12, 'data.latest_episodes');
    }
}
