<?php

namespace Tests\Feature;

use App\Models\Episode;
use App\Models\Series;
use Database\Seeders\OfficialSeriesSeeder;
use Illuminate\Foundation\DevCommands;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * «صيف جاف» gets each new episode's promo from Kanal D's official «Susuz Yaz Fragmanlar» playlist feed.
 */
class SyncOfficialPromosTest extends TestCase
{
    use RefreshDatabase;

    private const KANAL_D = 'UCFoe1tg8MuHjRzmqXtV816A';

    protected function setUp(): void
    {
        parent::setUp();

        // «صيف جاف» left the site on 2026-12-22; its entry is kept as a fixture so the sync stays tested.
        config(['content.official_series' => base_path('tests/Fixtures/official-series-dry-summer.json')]);
        Carbon::setTestNow('2026-12-22 20:00:00 UTC'); // episode 4 has just aired
        $this->seed(OfficialSeriesSeeder::class);
        Http::preventStrayRequests();
    }

    /**
     * @param  list<array{0: string, 1: string, 2: string, 3?: string}>  $videos  [id, title, published, channel]
     */
    private function feed(array $videos): string
    {
        $entries = collect($videos)->map(fn (array $video) => <<<XML
            <entry>
              <yt:videoId>{$video[0]}</yt:videoId>
              <yt:channelId>{$this->channel($video)}</yt:channelId>
              <title>{$video[1]}</title>
              <published>{$video[2]}</published>
            </entry>
            XML)->join("\n");

        return <<<XML
            <?xml version="1.0" encoding="UTF-8"?>
            <feed xmlns:yt="http://www.youtube.com/xml/schemas/2015" xmlns="http://www.w3.org/2005/Atom">
              <title>Susuz Yaz Fragmanlar</title>
              {$entries}
            </feed>
            XML;
    }

    private function channel(array $video): string
    {
        return $video[3] ?? self::KANAL_D;
    }

    private function fakeYouTube(string $feed, int $oembed = 200, int $stillFrame = 200): void
    {
        Http::fake([
            'www.youtube.com/feeds/videos.xml*' => Http::response($feed),
            'www.youtube.com/oembed*' => Http::response(['author_name' => 'KanalD'], $oembed),
            'i.ytimg.com/*' => Http::response('', $stillFrame),
        ]);
    }

    private function dramaSeries(): Series
    {
        return Series::where('title', 'صيف جاف')->firstOrFail();
    }

    public function test_adds_the_next_episode_with_its_first_official_promo(): void
    {
        $this->fakeYouTube($this->feed([
            ['NEWPROMO05B', 'Susuz Yaz 5. Bölüm 2. Fragman | Osman geri dönüyor', '2026-12-27T17:20:09+00:00'],
            ['NEWPROMO005', 'Susuz Yaz 5. Bölüm Fragmanı | Bahar ne yapacak?', '2026-12-22T19:15:00+00:00'],
            ['Z-RG0YuCxGQ', 'Susuz Yaz 4. Bölüm 2. Fragman | Osman her şeyi öğrendi! @kanald', '2026-12-20T17:20:09+00:00'],
            ['QS80Wgcyosc', 'Susuz Yaz 4. Bölüm Fragmanı | Osman ailesinin yanında! @kanald', '2026-12-15T20:12:16+00:00'],
            ['OTHERCHAN06', 'Susuz Yaz 6. Bölüm Fragmanı', '2026-12-22T19:30:00+00:00', 'UCnotKanalD000000000000'],
        ]));

        $this->artisan('promos:sync')->assertSuccessful();

        $series = $this->dramaSeries();
        $fifth = $series->episodes()->where('episode_number', 5)->firstOrFail();
        $this->assertSame('NEWPROMO005', $fifth->trailer_video_id);
        $this->assertNull($fifth->youtube_video_id);
        $this->assertNull($fifth->title);
        $this->assertSame(1, $fifth->season_number);
        // The Tuesday 20:00 (Turkey) after the promo came out, a week after episode 4.
        $this->assertSame('2026-12-29 17:00', $fifth->air_date->utc()->format('Y-m-d H:i'));
        $this->assertSame('https://i.ytimg.com/vi/NEWPROMO005/maxres1.jpg', $fifth->thumbnail);

        $this->assertSame('QS80Wgcyosc', $series->episodes()->where('episode_number', 4)->value('trailer_video_id'), 'An episode keeps its promo.');
        $this->assertFalse($series->episodes()->where('episode_number', 6)->exists(), 'Only the official channel counts.');

        $this->getJson('/api/promos')->assertJsonPath('data.0.id', $fifth->id);
    }

    public function test_running_again_adds_nothing(): void
    {
        $this->fakeYouTube($this->feed([
            ['NEWPROMO005', 'Susuz Yaz 5. Bölüm Fragmanı', '2026-12-22T19:15:00+00:00'],
        ]));

        $this->artisan('promos:sync')->assertSuccessful();
        $this->artisan('promos:sync')->assertSuccessful();

        $this->assertSame(5, $this->dramaSeries()->episodes()->count());
        $this->assertSame(5, Episode::count(), 'Nothing added anywhere else.');
    }

    public function test_skips_a_promo_that_cannot_be_embedded(): void
    {
        $this->fakeYouTube($this->feed([
            ['NEWPROMO005', 'Susuz Yaz 5. Bölüm Fragmanı', '2026-12-22T19:15:00+00:00'],
        ]), oembed: 401);

        $this->artisan('promos:sync')->assertSuccessful();

        $this->assertSame(4, $this->dramaSeries()->episodes()->count());
    }

    public function test_uses_the_standard_thumbnail_until_still_frames_exist(): void
    {
        $this->fakeYouTube($this->feed([
            ['NEWPROMO005', 'Susuz Yaz 5. Bölüm Fragmanı', '2026-12-22T19:15:00+00:00'],
        ]), stillFrame: 404);

        $this->artisan('promos:sync')->assertSuccessful();

        $this->assertSame('https://i.ytimg.com/vi/NEWPROMO005/hqdefault.jpg', $this->dramaSeries()->episodes()->where('episode_number', 5)->value('thumbnail'));
    }

    public function test_a_feed_that_cannot_be_read_changes_nothing(): void
    {
        Http::fake(['www.youtube.com/feeds/videos.xml*' => Http::response('Service Unavailable', 503)]);

        $this->artisan('promos:sync')->assertFailed();

        $this->assertSame(4, $this->dramaSeries()->episodes()->count());
    }

    public function test_runs_every_hour(): void
    {
        $this->artisan('schedule:list')->assertSuccessful()->expectsOutputToContain('promos:sync');
    }

    public function test_the_dev_command_runs_the_scheduler(): void
    {
        $this->assertContains('php artisan schedule:work', array_column(DevCommands::commands(), 'command'));
    }
}
