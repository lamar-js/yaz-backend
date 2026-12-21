<?php

namespace Tests\Feature\Api;

use App\Models\Episode;
use App\Models\Series;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UpcomingEpisodesApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_lists_only_future_episodes_with_a_trailer_soonest_first(): void
    {
        $series = Series::factory()->create(['title' => 'ليل إسطنبول']);
        $later = Episode::factory()->for($series)->create(['air_date' => now()->addDays(5)]);
        $sooner = Episode::factory()->for($series)->create(['air_date' => now()->addDay()]);
        Episode::factory()->for($series)->create(['air_date' => now()->addDays(2), 'trailer_video_id' => null]);
        Episode::factory()->for($series)->released()->create();

        $this->getJson('/api/episodes/upcoming')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $sooner->id)
            ->assertJsonPath('data.1.id', $later->id)
            ->assertJsonPath('data.0.series.title', 'ليل إسطنبول')
            ->assertJsonPath('data.0.status', 'upcoming')
            ->assertJsonPath('data.0.youtube_video_id', null)
            ->assertJsonPath('data.1.youtube_video_id', null);
    }
}
