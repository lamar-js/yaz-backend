<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Episode;
use App\Models\Series;
use App\Support\OfficialSeries;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Real series their rights holders publish free on YouTube, listed in database/data/official-series.json.
 * Yaz plays them through YouTube's embedded player. A series whose full episodes air only on TV has just
 * its official promos: each episode has a promo and an air date but no episode video. Safe to run more
 * than once: a series is matched by its title and an episode by its season and number.
 */
class OfficialSeriesSeeder extends Seeder
{
    private const NO_ARABIC_SUBTITLES = 'لا تتوفر ترجمة عربية لهذه الحلقة على يوتيوب؛ الترجمة المتاحة إنجليزية.';

    private const NO_ARABIC_SUBTITLES_EN = 'This episode has no Arabic subtitles on YouTube; English subtitles are available.';

    public function run(): void
    {
        foreach (OfficialSeries::all() as $item) {
            $category = Category::firstOrCreate(
                ['slug' => $item['category']['slug']],
                ['name' => $item['category']['name'], 'translations' => ['en' => ['name' => $item['category']['en']]]],
            );

            $series = Series::updateOrCreate(['title' => $item['title']], [
                'category_id' => $category->id,
                'description' => $item['description'],
                'translations' => ['en' => $item['en']],
                'poster' => $item['poster'],
                'backdrop' => $item['backdrop'],
                'year' => $item['year'],
                'status' => $item['status'],
                'cast' => $item['cast'],
                'director' => $item['director'],
                'language' => $item['language'],
                'tags' => $item['tags'],
                'is_featured' => $item['is_featured'] ?? false,
            ]);

            foreach ($item['episodes'] as $episode) {
                $videoId = $episode['youtube_video_id'] ?? null;
                $promoId = $episode['trailer_video_id'] ?? null;
                $noArabic = $videoId && ! ($episode['arabic_subtitles'] ?? true);

                Episode::updateOrCreate(
                    ['series_id' => $series->id, 'season_number' => $episode['season'] ?? 1, 'episode_number' => $episode['number']],
                    [
                        'title' => null,
                        'youtube_video_id' => $videoId,
                        'trailer_video_id' => $promoId,
                        // Air times are written with their own offset (Turkey); the database keeps the app's time zone.
                        'air_date' => isset($episode['air_date']) ? Carbon::parse($episode['air_date'])->setTimezone(config('app.timezone')) : null,
                        'duration_minutes' => $episode['duration_minutes'] ?? null,
                        // A promo's own thumbnail carries big titles; its first still frame does not.
                        'thumbnail' => $videoId ? "https://i.ytimg.com/vi/{$videoId}/maxresdefault.jpg" : "https://i.ytimg.com/vi/{$promoId}/maxres1.jpg",
                        'description' => $noArabic ? self::NO_ARABIC_SUBTITLES : null,
                        'translations' => $noArabic ? ['en' => ['description' => self::NO_ARABIC_SUBTITLES_EN]] : null,
                    ],
                );
            }
        }
    }
}
