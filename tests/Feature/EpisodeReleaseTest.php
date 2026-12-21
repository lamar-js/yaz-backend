<?php

namespace Tests\Feature;

use App\Models\Episode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EpisodeReleaseTest extends TestCase
{
    use RefreshDatabase;

    public function test_episode_without_air_date_is_released(): void
    {
        $episode = Episode::factory()->create(['air_date' => null]);

        $this->assertTrue($episode->isReleased());
    }

    public function test_episode_with_past_air_date_is_released(): void
    {
        $episode = Episode::factory()->create(['air_date' => now()->subDay()]);

        $this->assertTrue($episode->isReleased());
    }

    public function test_episode_airing_exactly_now_is_released(): void
    {
        $this->freezeTime();

        $episode = Episode::factory()->create(['air_date' => now()]);

        $this->assertTrue($episode->isReleased());
    }

    public function test_episode_with_future_air_date_is_upcoming(): void
    {
        $episode = Episode::factory()->create(['air_date' => now()->addHour()]);

        $this->assertFalse($episode->isReleased());
    }

    public function test_upcoming_scope_returns_only_future_episodes(): void
    {
        $upcoming = Episode::factory()->upcoming()->create();
        Episode::factory()->released()->create();
        Episode::factory()->create(['air_date' => null]);

        $this->assertSame([$upcoming->id], Episode::upcoming()->pluck('id')->all());
    }
}
