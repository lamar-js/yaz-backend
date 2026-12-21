<?php

namespace Tests\Feature\Api;

use App\Models\Episode;
use App\Models\Series;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LessonPartsTest extends TestCase
{
    use RefreshDatabase;

    public function test_split_lessons_come_in_order_with_their_part(): void
    {
        $series = Series::factory()->create();
        Episode::factory()->for($series)->create(['episode_number' => 3, 'part' => 1]);
        Episode::factory()->for($series)->create(['episode_number' => 4, 'part' => 0]);
        Episode::factory()->for($series)->create(['episode_number' => 3, 'part' => 2]);

        $episodes = $this->getJson("/api/series/{$series->id}")->assertOk()->json('data.episodes');

        $this->assertSame(
            [[3, 1], [3, 2], [4, 0]],
            array_map(fn (array $episode) => [$episode['episode_number'], $episode['part']], $episodes),
        );
    }

    public function test_a_split_lesson_counts_once(): void
    {
        $series = Series::factory()->create();
        Episode::factory()->for($series)->create(['episode_number' => 3, 'part' => 1]);
        Episode::factory()->for($series)->create(['episode_number' => 3, 'part' => 2]);
        Episode::factory()->for($series)->create(['episode_number' => 4]);

        $this->getJson('/api/series')->assertOk()->assertJsonPath('data.0.episodes_count', 2);
        $this->getJson("/api/series/{$series->id}")->assertOk()->assertJsonPath('data.episodes_count', 2);
    }

    public function test_episodes_are_whole_unless_split(): void
    {
        $episode = Episode::factory()->create();

        $this->assertSame(0, $episode->fresh()->part);
    }
}
