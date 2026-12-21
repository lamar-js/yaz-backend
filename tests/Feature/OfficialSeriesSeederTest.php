<?php

namespace Tests\Feature;

use App\Models\Episode;
use App\Models\Series;
use Database\Seeders\OfficialSeriesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class OfficialSeriesSeederTest extends TestCase
{
    use RefreshDatabase;

    private function data(): array
    {
        return json_decode(File::get(database_path('data/official-series.json')), true, flags: JSON_THROW_ON_ERROR);
    }

    public function test_seeds_yunus_emre_with_its_official_youtube_episodes(): void
    {
        $this->seed(OfficialSeriesSeeder::class);

        $series = Series::where('title', 'يونس أمره: رحلة الصوفي')->firstOrFail();
        $this->assertSame('history', $series->category->slug);
        $this->assertSame('completed', $series->status);
        $this->assertTrue($series->is_featured, 'Shown in the home billboard.');
        $this->assertSame('التركية — مترجم للعربية', $series->language);
        $this->assertSame(21, $series->episodes()->count());

        $first = $series->episodes()->first();
        $this->assertSame([1, 1, 'fymabz10H6Y', 57], [$first->season_number, $first->episode_number, $first->youtube_video_id, $first->duration_minutes]);
        $this->assertNull($first->title);
        $this->assertTrue($first->isReleased());
        $this->assertSame('https://i.ytimg.com/vi/fymabz10H6Y/maxresdefault.jpg', $first->thumbnail);

        // The one episode YouTube has no Arabic captions for says so.
        $sixth = $series->episodes()->where('episode_number', 6)->first();
        $this->assertStringContainsString('ترجمة عربية', $sixth->description);
        $this->assertNull($first->description);

        $this->getJson("/api/series/{$series->id}")
            ->assertOk()
            ->assertJsonPath('data.episodes.0.youtube_video_id', 'fymabz10H6Y')
            ->assertJsonPath('data.episodes.0.title', null)
            ->assertJsonPath('data.poster', 'https://i.ytimg.com/vi/G3204i-VlQ4/maxres1.jpg');
    }

    public function test_seeds_dry_summer_with_its_official_promos_only(): void
    {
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

        $this->assertSame(2, Series::count());
        $this->assertSame(25, Episode::count());
    }

    public function test_data_file_lists_unique_youtube_ids_in_order(): void
    {
        foreach ($this->data()['series'] as $series) {
            $episodes = $series['episodes'];
            $this->assertSame(range(1, count($episodes)), array_column($episodes, 'number'));

            $ids = [];
            foreach ($episodes as $episode) {
                $this->assertTrue(isset($episode['youtube_video_id']) || isset($episode['trailer_video_id']), "{$series['title']}: episode {$episode['number']} has no video");
                array_push($ids, ...array_filter([$episode['youtube_video_id'] ?? null, $episode['trailer_video_id'] ?? null]));
            }
            $this->assertSame($ids, array_values(array_unique($ids)), "{$series['title']}: duplicate video id");
            foreach ($ids as $id) {
                $this->assertMatchesRegularExpression('/^[\w-]{11}$/', $id);
            }
        }
    }
}
