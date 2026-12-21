<?php

namespace Tests\Feature\Api;

use App\Models\Category;
use App\Models\Episode;
use App\Models\Series;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * «الإعلانات» = promos announcing a series' new episode (not commercials).
 */
class PromosApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_lists_the_newest_promo_of_each_series_upcoming_first(): void
    {
        $ongoing = Series::factory()->create(['title' => 'مسلسل مستمر']);
        Episode::factory()->for($ongoing)->create(['air_date' => now()->subWeek()]);
        $next = Episode::factory()->for($ongoing)->upcoming()->create(['youtube_video_id' => 'secretVideo']);
        $finished = Series::factory()->create();
        Episode::factory()->for($finished)->create(['air_date' => now()->subWeeks(3)]);
        $last = Episode::factory()->for($finished)->create(['air_date' => now()->subDays(2)]);
        Episode::factory()->create(['trailer_video_id' => null, 'air_date' => now()->subHour()]);

        $this->getJson('/api/promos')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $next->id)
            ->assertJsonPath('data.0.status', 'upcoming')
            ->assertJsonPath('data.0.trailer_video_id', $next->trailer_video_id)
            ->assertJsonPath('data.0.youtube_video_id', null)
            ->assertJsonPath('data.0.series.title', 'مسلسل مستمر')
            ->assertJsonPath('data.1.id', $last->id);
    }

    public function test_filters_by_series_category_and_limits(): void
    {
        $drama = Category::factory()->create(['slug' => 'drama']);
        $newest = Episode::factory()->for(Series::factory()->for($drama))->create(['air_date' => now()->subDay()]);
        Episode::factory()->for(Series::factory()->for($drama))->create(['air_date' => now()->subDays(2)]);
        Episode::factory()->create(['air_date' => now()->subHour()]);

        $this->getJson('/api/promos?category=drama&limit=1')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $newest->id);
    }

    public function test_commercials_are_gone(): void
    {
        $this->assertFalse(Schema::hasTable('ads'));
        $this->getJson('/api/ads')->assertNotFound();
        $this->postJson('/api/plays', ['type' => 'ad', 'id' => 1])->assertUnprocessable();
    }
}
