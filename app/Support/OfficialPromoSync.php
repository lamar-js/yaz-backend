<?php

namespace App\Support;

use App\Models\Episode;
use App\Models\Series;
use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Adds a series' new episodes from its broadcaster's official YouTube promo playlist (public feed, no key):
 * each new episode gets its first promo and its airing time, and no episode video (the full episode airs
 * on TV). Only videos uploaded by the broadcaster's own channel that can be embedded are used; an
 * episode that already has a promo keeps it.
 */
final class OfficialPromoSync
{
    private const FEED = 'https://www.youtube.com/feeds/videos.xml';

    private const YT_NAMESPACE = 'http://www.youtube.com/xml/schemas/2015';

    /**
     * @param  array{playlist_id: string, channel_id: string, title_pattern: string, airs: array{weekday: string, time: string, timezone: string}}  $config
     * @return list<Episode> the episodes that got a promo
     *
     * @throws RuntimeException when the feed cannot be read
     */
    public function sync(Series $series, array $config): array
    {
        $added = [];

        foreach ($this->promos($config) as $number => $promo) {
            $episode = $series->episodes()->firstOrNew(['season_number' => 1, 'episode_number' => $number]);
            if ($episode->trailer_video_id !== null || ! $this->embeddable($promo['id'])) {
                continue;
            }

            $episode->trailer_video_id = $promo['id'];
            $episode->thumbnail ??= $this->stillFrame($promo['id']);
            $episode->air_date ??= $this->airDate($series, $number, $promo['published'], $config['airs']);
            $episode->save();
            $added[] = $episode;
        }

        return $added;
    }

    /**
     * Each episode's earliest promo ("Fragmanı" before "2. Fragman"), by episode number.
     *
     * @return array<int, array{id: string, published: CarbonImmutable, order: int}>
     */
    private function promos(array $config): array
    {
        $response = Http::timeout(20)->get(self::FEED, ['playlist_id' => $config['playlist_id']]);
        $feed = $response->successful()
            ? simplexml_load_string($response->body(), options: LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING)
            : false;

        if ($feed === false) {
            throw new RuntimeException("Could not read the promo feed (HTTP {$response->status()}).");
        }

        $promos = [];
        foreach ($feed->entry as $entry) {
            $youtube = $entry->children(self::YT_NAMESPACE);
            $videoId = (string) $youtube->videoId;

            if ((string) $youtube->channelId !== $config['channel_id']
                || ! preg_match('/^[\w-]{11}$/', $videoId)
                || ! preg_match('~'.$config['title_pattern'].'~u', (string) $entry->title, $match)) {
                continue;
            }

            $number = (int) $match[1];
            $order = (int) ($match[2] ?? 0) ?: 1;
            if (! isset($promos[$number]) || $order < $promos[$number]['order']) {
                $promos[$number] = ['id' => $videoId, 'published' => CarbonImmutable::parse((string) $entry->published), 'order' => $order];
            }
        }

        ksort($promos);

        return $promos;
    }

    /** Public, and the owner allows playing it on other sites. */
    private function embeddable(string $videoId): bool
    {
        return Http::timeout(10)
            ->get('https://www.youtube.com/oembed', ['url' => "https://www.youtube.com/watch?v={$videoId}", 'format' => 'json'])
            ->successful();
    }

    /** A still frame from the promo (its own thumbnail carries big titles); YouTube makes them a little after upload. */
    private function stillFrame(string $videoId): string
    {
        $frame = "https://i.ytimg.com/vi/{$videoId}/maxres1.jpg";

        return Http::timeout(10)->head($frame)->successful() ? $frame : "https://i.ytimg.com/vi/{$videoId}/hqdefault.jpg";
    }

    /**
     * The first airing slot after the promo came out, and no earlier than a week after the previous episode
     * (a series' very first teaser can come out weeks before it starts).
     *
     * @param  array{weekday: string, time: string, timezone: string}  $airs
     */
    private function airDate(Series $series, int $number, CarbonImmutable $published, array $airs): Carbon
    {
        [$hour, $minute] = array_map('intval', explode(':', $airs['time']));
        $weekday = array_search(ucfirst(strtolower($airs['weekday'])), Carbon::getDays(), true);

        $slot = $published->setTimezone($airs['timezone'])->setTime($hour, $minute);
        while ($slot->dayOfWeek !== $weekday || $slot->lessThanOrEqualTo($published)) {
            $slot = $slot->addDay();
        }

        $previous = $series->episodes()->where('season_number', 1)->where('episode_number', $number - 1)->value('air_date');
        if ($previous !== null) {
            $slot = $slot->max(CarbonImmutable::parse($previous, config('app.timezone'))->addWeek());
        }

        return Carbon::instance($slot)->setTimezone(config('app.timezone'));
    }
}
