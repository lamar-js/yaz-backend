<?php

namespace Tests\Feature\Api;

use App\Models\Episode;
use App\Models\Movie;
use App\Models\Series;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * "قائمتي" and watch progress for signed-in accounts, so they follow the person across devices.
 */
class LibraryApiTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    public function test_guests_have_no_library(): void
    {
        $this->getJson('/api/me/library')->assertUnauthorized();
        $this->putJson('/api/me/list/series/1')->assertUnauthorized();
        $this->putJson('/api/me/progress/movie/1', ['position' => 1, 'duration' => 2])->assertUnauthorized();
    }

    public function test_saves_and_removes_list_items(): void
    {
        $series = Series::factory()->create(['title' => 'قصر على البوسفور']);
        $movie = Movie::factory()->create();

        $this->actingAs($this->user)->putJson("/api/me/list/series/{$series->id}")->assertCreated();
        $this->travel(1)->minutes();
        $this->putJson("/api/me/list/movie/{$movie->id}")->assertCreated();
        $this->putJson("/api/me/list/movie/{$movie->id}")->assertOk(); // saving twice keeps one entry

        $this->getJson('/api/me/library')
            ->assertOk()
            ->assertJsonCount(2, 'data.list')
            ->assertJsonPath('data.list.0.type', 'movie')
            ->assertJsonPath('data.list.0.id', $movie->id)
            ->assertJsonPath('data.list.1.type', 'series')
            ->assertJsonPath('data.list.1.item.title', 'قصر على البوسفور');

        $this->deleteJson("/api/me/list/series/{$series->id}")->assertNoContent();
        $this->getJson('/api/me/library')->assertJsonCount(1, 'data.list');
    }

    public function test_rejects_unknown_content(): void
    {
        $this->actingAs($this->user)->putJson('/api/me/list/series/999')->assertNotFound();
        $this->putJson('/api/me/list/episode/1')->assertNotFound();
        $this->putJson('/api/me/progress/series/1', ['position' => 1, 'duration' => 2])->assertNotFound();
    }

    public function test_records_progress_for_released_content_only(): void
    {
        $episode = Episode::factory()->create(['episode_number' => 3, 'season_number' => 1]);
        $upcoming = Episode::factory()->upcoming()->create();

        $this->actingAs($this->user)
            ->putJson("/api/me/progress/episode/{$episode->id}", ['position' => 600, 'duration' => 2700])
            ->assertOk();
        $this->putJson("/api/me/progress/episode/{$episode->id}", ['position' => 900.4, 'duration' => 2700])->assertOk();
        $this->putJson("/api/me/progress/episode/{$upcoming->id}", ['position' => 10, 'duration' => 2700])->assertUnprocessable();
        $this->putJson("/api/me/progress/episode/{$episode->id}", ['position' => 10, 'duration' => 0])->assertUnprocessable();

        $this->getJson('/api/me/library')
            ->assertJsonCount(1, 'data.progress')
            ->assertJsonPath('data.progress.0.type', 'episode')
            ->assertJsonPath('data.progress.0.position', 900)
            ->assertJsonPath('data.progress.0.duration', 2700)
            ->assertJsonPath('data.progress.0.item.episode_number', 3)
            ->assertJsonPath('data.progress.0.item.series.id', $episode->series_id);

        $this->deleteJson("/api/me/progress/episode/{$episode->id}")->assertNoContent();
        $this->getJson('/api/me/library')->assertJsonCount(0, 'data.progress');
    }

    public function test_each_account_sees_only_its_own_library(): void
    {
        $series = Series::factory()->create();
        $other = User::factory()->create();

        $this->actingAs($other)->putJson("/api/me/list/series/{$series->id}");
        $this->actingAs($this->user)->getJson('/api/me/library')->assertJsonCount(0, 'data.list');
    }

    public function test_import_merges_what_was_saved_before_signing_in(): void
    {
        $kept = Series::factory()->create();
        $local = Series::factory()->create();
        $episode = Episode::factory()->create();
        $movie = Movie::factory()->create();

        $this->actingAs($this->user)->putJson("/api/me/list/series/{$kept->id}");
        $this->putJson("/api/me/progress/movie/{$movie->id}", ['position' => 500, 'duration' => 5000]);

        $this->postJson('/api/me/library/import', [
            'list' => [
                ['type' => 'series', 'id' => $local->id, 'added_at' => now()->subDay()->getTimestampMs()],
                ['type' => 'series', 'id' => $kept->id],
                ['type' => 'movie', 'id' => $movie->id],
                ['type' => 'series', 'id' => 999], // deleted since: skipped
            ],
            'progress' => [
                ['type' => 'episode', 'id' => $episode->id, 'position' => 120, 'duration' => 2400, 'updated_at' => now()->getTimestampMs()],
                // Older than what the account already has: the account wins.
                ['type' => 'movie', 'id' => $movie->id, 'position' => 50, 'duration' => 5000, 'updated_at' => now()->subWeek()->getTimestampMs()],
            ],
        ])
            ->assertOk()
            ->assertJsonCount(3, 'data.list')
            ->assertJsonCount(2, 'data.progress');

        $this->assertSame(500, $this->user->watchProgress()->where('watchable_type', 'movie')->value('position_seconds'));
        $this->assertSame(120, $this->user->watchProgress()->where('watchable_type', 'episode')->value('position_seconds'));
    }

    public function test_import_skips_commercials_saved_before_they_were_removed(): void
    {
        $series = Series::factory()->create();

        $this->actingAs($this->user)->postJson('/api/me/library/import', [
            'list' => [['type' => 'ad', 'id' => 1], ['type' => 'series', 'id' => $series->id]],
            'progress' => [['type' => 'ad', 'id' => 1, 'position' => 10, 'duration' => 45]],
        ])
            ->assertOk()
            ->assertJsonCount(1, 'data.list')
            ->assertJsonPath('data.list.0.type', 'series')
            ->assertJsonCount(0, 'data.progress');
    }

    public function test_import_rejects_bad_input(): void
    {
        $this->actingAs($this->user)->postJson('/api/me/library/import', [
            'list' => [['type' => 'user', 'id' => 1]],
        ])->assertUnprocessable();

        $this->postJson('/api/me/library/import', [
            'list' => array_fill(0, 501, ['type' => 'series', 'id' => 1]),
        ])->assertUnprocessable();
    }

    public function test_stats_count_finished_series_saved_items_and_episodes_this_month(): void
    {
        $finished = Series::factory()->create();
        $finishedEpisodes = Episode::factory()->count(2)->for($finished)->create();
        Episode::factory()->upcoming()->for($finished)->create(); // not out yet: does not block "finished"

        $started = Series::factory()->create();
        $startedEpisodes = Episode::factory()->count(2)->for($started)->create();

        $this->actingAs($this->user);
        foreach ($finishedEpisodes as $episode) {
            $this->putJson("/api/me/progress/episode/{$episode->id}", ['position' => 2380, 'duration' => 2400]);
        }
        $this->putJson("/api/me/progress/episode/{$startedEpisodes[0]->id}", ['position' => 2400, 'duration' => 2400]);
        $this->putJson("/api/me/progress/episode/{$startedEpisodes[1]->id}", ['position' => 300, 'duration' => 2400]);
        $this->putJson("/api/me/list/series/{$started->id}");

        // Watched last month: not counted this month.
        $this->user->watchProgress()->where('watchable_id', $finishedEpisodes[0]->id)
            ->update(['updated_at' => now()->subMonthNoOverflow()->startOfMonth()]);

        $this->getJson('/api/me/stats')
            ->assertOk()
            ->assertJsonPath('data.completed_series', 1)
            ->assertJsonPath('data.list_count', 1)
            ->assertJsonPath('data.episodes_this_month', 2);
    }
}
