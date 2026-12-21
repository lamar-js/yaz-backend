<?php

namespace Tests\Feature\Api;

use App\Models\Category;
use App\Models\Episode;
use App\Models\Series;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SeriesApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_lists_series_newest_first_with_category_and_episode_count(): void
    {
        $category = Category::factory()->create(['name' => 'دراما', 'slug' => 'drama']);
        $older = Series::factory()->for($category)->create(['created_at' => now()->subDays(3)]);
        $newer = Series::factory()->for($category)->create();
        Episode::factory()->count(3)->for($newer)->create();

        $response = $this->getJson('/api/series');

        $response->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $newer->id)
            ->assertJsonPath('data.0.episodes_count', 3)
            ->assertJsonPath('data.0.category.slug', 'drama')
            ->assertJsonPath('data.0.category.name', 'دراما')
            ->assertJsonPath('data.1.id', $older->id)
            ->assertJsonPath('data.1.episodes_count', 0);
    }

    public function test_index_respects_limit(): void
    {
        Series::factory()->count(8)->create();

        $this->getJson('/api/series?limit=6')->assertOk()->assertJsonCount(6, 'data');
    }

    public function test_index_filters_by_category_slug(): void
    {
        $drama = Category::factory()->create(['slug' => 'drama']);
        $comedy = Category::factory()->create(['slug' => 'comedy']);
        $dramaSeries = Series::factory()->for($drama)->create();
        Series::factory()->for($comedy)->create();

        $this->getJson('/api/series?category=drama')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $dramaSeries->id);
    }

    public function test_unknown_category_returns_empty_list(): void
    {
        Series::factory()->create();

        $this->getJson('/api/series?category=nope')->assertOk()->assertJsonCount(0, 'data');
    }

    #[DataProvider('invalidLimits')]
    public function test_invalid_limit_returns_422(string $limit): void
    {
        $this->getJson("/api/series?limit={$limit}")
            ->assertUnprocessable()
            ->assertJsonValidationErrors('limit');
    }

    public static function invalidLimits(): array
    {
        return [['abc'], ['0'], ['500']];
    }

    public function test_is_new_flag(): void
    {
        $fresh = Series::factory()->create();
        $old = Series::factory()->create(['created_at' => now()->subDays(15)]);

        $this->getJson("/api/series/{$fresh->id}")->assertJsonPath('data.is_new', true);
        $this->getJson("/api/series/{$old->id}")->assertJsonPath('data.is_new', false);
    }

    public function test_show_returns_episodes_ordered_by_number(): void
    {
        $series = Series::factory()->create();
        Episode::factory()->for($series)->create(['episode_number' => 2]);
        Episode::factory()->for($series)->create(['episode_number' => 1]);

        $this->getJson("/api/series/{$series->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $series->id)
            ->assertJsonPath('data.episodes.0.episode_number', 1)
            ->assertJsonPath('data.episodes.1.episode_number', 2);
    }

    public function test_show_hides_video_of_upcoming_episode_but_shows_trailer(): void
    {
        $this->freezeTime();
        $series = Series::factory()->create();
        $episode = Episode::factory()->for($series)->create([
            'air_date' => now()->addDays(2),
            'youtube_video_id' => 'secretVideo',
            'trailer_video_id' => 'promoVideo1',
        ]);

        $response = $this->getJson("/api/series/{$series->id}");

        $response->assertOk()
            ->assertJsonPath('data.episodes.0.status', 'upcoming')
            ->assertJsonPath('data.episodes.0.youtube_video_id', null)
            ->assertJsonPath('data.episodes.0.trailer_video_id', 'promoVideo1')
            ->assertJsonPath('data.episodes.0.air_date', $episode->air_date->toIso8601String());
        $this->assertStringNotContainsString('secretVideo', $response->getContent());
    }

    public function test_show_exposes_video_of_released_episode(): void
    {
        $series = Series::factory()->create();
        Episode::factory()->for($series)->released()->create(['youtube_video_id' => 'publicVideo']);

        $this->getJson("/api/series/{$series->id}")
            ->assertJsonPath('data.episodes.0.status', 'released')
            ->assertJsonPath('data.episodes.0.youtube_video_id', 'publicVideo');
    }

    public function test_show_series_without_episodes(): void
    {
        $series = Series::factory()->create();

        $this->getJson("/api/series/{$series->id}")
            ->assertOk()
            ->assertJsonPath('data.episodes', [])
            ->assertJsonPath('data.episodes_count', 0);
    }

    public function test_show_missing_series_returns_json_404(): void
    {
        $this->getJson('/api/series/999')->assertNotFound()->assertJsonStructure(['message']);
    }

    public function test_new_episode_flag_marks_series_with_an_episode_out_this_week(): void
    {
        $fresh = Series::factory()->create();
        Episode::factory()->for($fresh)->create(['air_date' => now()->subDays(2)]);
        $quiet = Series::factory()->create();
        Episode::factory()->for($quiet)->create(['air_date' => now()->subDays(10)]);
        // An episode that has not aired yet is not "new".
        Episode::factory()->for($quiet)->create(['air_date' => now()->addDay()]);
        $empty = Series::factory()->create();
        // Out this week, but only its promo is on the site (the full episode airs on TV): nothing new to watch.
        $promoOnly = Series::factory()->create();
        Episode::factory()->for($promoOnly)->create(['air_date' => now()->subDay(), 'youtube_video_id' => null]);

        $flags = collect($this->getJson('/api/series')->assertOk()->json('data'))->pluck('has_new_episode', 'id');

        $this->assertTrue($flags[$fresh->id]);
        $this->assertFalse($flags[$quiet->id]);
        $this->assertFalse($flags[$empty->id]);
        $this->assertFalse($flags[$promoOnly->id]);
        $this->getJson("/api/series/{$fresh->id}")->assertJsonPath('data.has_new_episode', true);
    }
}
