<?php

namespace Tests\Feature;

use App\Models\Episode;
use App\Models\Series;
use Database\Seeders\OfficialSeriesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class OfficialSeriesSeederTest extends TestCase
{
    use RefreshDatabase;

    private function data(): array
    {
        return json_decode(File::get(database_path('data/official-series.json')), true, flags: JSON_THROW_ON_ERROR);
    }

    public function test_seeds_the_seerah_lessons_from_the_lecturers_channel(): void
    {
        $this->seed(OfficialSeriesSeeder::class);

        $series = Series::where('title', 'السيرة النبوية')->firstOrFail();
        $this->assertSame(['seerah', 'completed', 'العربية', 'أحمد عامر'], [$series->category->slug, $series->status, $series->language, $series->cast]);
        $this->assertTrue($series->is_featured, 'Shown in the home billboard.');
        $this->assertSame([null, null, null], [$series->poster, $series->backdrop, $series->director], 'No pictures of people; no director.');
        $this->assertSame("The Prophet's Seerah", $series->translations['en']['title']);
        $this->assertSame(26, $series->episodes()->count(), '25 lessons, lesson 3 in two parts.');

        $lessons = $series->episodes()->get();
        $first = $lessons->first();
        $this->assertSame([1, 1, 0, 'LI99lWP1zac', 46], [$first->season_number, $first->episode_number, $first->part, $first->youtube_video_id, $first->duration_minutes]);
        $this->assertSame('العالم قبل الإسلام', $first->title);
        $this->assertSame('The World Before Islam', $first->translations['en']['title']);
        $this->assertNull($first->description, 'Arabic lessons need no subtitle note.');
        $this->assertTrue($first->isReleased());
        $this->assertSame('https://i.ytimg.com/vi/LI99lWP1zac/maxresdefault.jpg', $first->thumbnail);

        $this->assertSame([[3, 1, 'nqpVIANGU-o'], [3, 2, 'YdWK45slrqc'], [4, 0, '6SiKw-qQ6mk']], $lessons->slice(2, 3)->map(fn (Episode $e) => [$e->episode_number, $e->part, $e->youtube_video_id])->values()->all());
        $this->assertSame([25, 'k8CLspkQSEk', 'وفاة النبي ﷺ'], [$lessons->last()->episode_number, $lessons->last()->youtube_video_id, $lessons->last()->title]);
        // YouTube has no large thumbnail for lesson 14.
        $this->assertSame('https://i.ytimg.com/vi/b7YVYhcQdfU/hqdefault.jpg', $lessons->firstWhere('episode_number', 14)->thumbnail);

        $this->getJson("/api/series/{$series->id}")
            ->assertOk()
            ->assertJsonPath('data.poster', null)
            ->assertJsonPath('data.episodes.0.title', 'العالم قبل الإسلام')
            ->assertJsonPath('data.episodes.2.part', 1)
            ->assertJsonPath('data.episodes.3.part', 2);
        $this->getJson("/api/series/{$series->id}", ['Accept-Language' => 'en'])
            ->assertJsonPath('data.title', "The Prophet's Seerah")
            ->assertJsonPath('data.episodes.0.title', 'The World Before Islam');
    }

    public function test_promo_sync_does_nothing_when_no_series_follows_promos(): void
    {
        $this->seed(OfficialSeriesSeeder::class);
        Http::preventStrayRequests();

        $this->artisan('promos:sync')->assertSuccessful();

        $this->assertSame(26, Episode::count());
    }

    public function test_seeds_dry_summer_with_its_official_promos_only(): void
    {
        config(['content.official_series' => base_path('tests/Fixtures/official-series-dry-summer.json')]);
        Carbon::setTestNow('2026-12-22 10:00:00 UTC'); // the morning episode 4 airs

        $this->seed(OfficialSeriesSeeder::class);

        $series = Series::where('title', 'صيف جاف')->firstOrFail();
        $this->assertSame(['drama', 'ongoing', 2026], [$series->category->slug, $series->status, $series->year]);
        $this->assertStringNotContainsString('مترجم', $series->language, 'Its promos have no Arabic subtitles.');

        $episodes = $series->episodes()->orderBy('episode_number')->get();
        $this->assertSame([1, 2, 3, 4], $episodes->pluck('episode_number')->all());
        $this->assertSame([null], $episodes->pluck('youtube_video_id')->unique()->values()->all(), 'Full episodes are not on YouTube.');
        $this->assertSame('QZrnKu_ddd8', $episodes[0]->trailer_video_id);
        $this->assertSame('https://i.ytimg.com/vi/QZrnKu_ddd8/maxres1.jpg', $episodes[0]->thumbnail);
        $this->assertSame('2026-12-01 17:00', $episodes[0]->air_date->utc()->format('Y-m-d H:i'));
        $this->assertSame(131, $episodes[0]->duration_minutes);
        $this->assertTrue($episodes[2]->isReleased());
        $this->assertFalse($episodes[3]->isReleased());

        // Its upcoming episode's promo is what «الإعلانات» shows first.
        $this->getJson('/api/promos')
            ->assertOk()
            ->assertJsonPath('data.0.id', $episodes[3]->id)
            ->assertJsonPath('data.0.status', 'upcoming')
            ->assertJsonPath('data.0.trailer_video_id', 'QS80Wgcyosc');
    }

    public function test_seeding_twice_keeps_a_single_copy(): void
    {
        $this->seed(OfficialSeriesSeeder::class);
        $this->seed(OfficialSeriesSeeder::class);

        $this->assertSame(1, Series::count());
        $this->assertSame(26, Episode::count());
    }

    public function test_data_file_lists_unique_youtube_ids_in_order(): void
    {
        foreach ($this->data()['series'] as $series) {
            $episodes = $series['episodes'];
            $lessons = array_values(array_unique(array_column($episodes, 'number')));
            $this->assertSame(range(1, count($lessons)), $lessons, "{$series['title']}: lessons out of order");
            $keys = array_map(fn (array $episode) => sprintf('%03d.%d', $episode['number'], $episode['part'] ?? 0), $episodes);
            $sorted = $keys;
            sort($sorted);
            $this->assertSame($sorted, $keys, "{$series['title']}: parts out of order");
            $this->assertSame($keys, array_values(array_unique($keys)), "{$series['title']}: a lesson part is listed twice");

            $ids = [];
            foreach ($episodes as $episode) {
                $this->assertTrue(isset($episode['youtube_video_id']) || isset($episode['trailer_video_id']), "{$series['title']}: episode {$episode['number']} has no video");
                $this->assertNotEmpty($episode['en_title'] ?? null, "{$series['title']}: lesson {$episode['number']} has no English title");
                array_push($ids, ...array_filter([$episode['youtube_video_id'] ?? null, $episode['trailer_video_id'] ?? null]));
            }
            $this->assertSame($ids, array_values(array_unique($ids)), "{$series['title']}: duplicate video id");
            foreach ($ids as $id) {
                $this->assertMatchesRegularExpression('/^[\w-]{11}$/', $id);
            }
        }
    }
}
