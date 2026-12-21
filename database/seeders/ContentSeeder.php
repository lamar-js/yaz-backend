<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Episode;
use App\Models\ListItem;
use App\Models\Movie;
use App\Models\Play;
use App\Models\Series;
use App\Models\WatchProgress;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * The genre categories (home screen chips). All content is real (OfficialSeriesSeeder); the demo series
 * and movies that used to be seeded here are removed, together with plays, list items and
 * watch progress pointing at them, but only while their videos are still placeholders (demo-...).
 * Safe to run more than once.
 */
class ContentSeeder extends Seeder
{
    /** Genre chips, in the order the home screen shows them. */
    private const CATEGORIES = [
        'drama' => ['دراما', 'Drama'],
        'romance' => ['رومانسي', 'Romance'],
        'history' => ['تاريخي', 'Historical'],
        'family-drama' => ['عائلي', 'Family'],
        'thriller-crime' => ['تشويق وجريمة', 'Crime & Thriller'],
        'comedy' => ['كوميديا', 'Comedy'],
        'action' => ['أكشن', 'Action'],
    ];

    /** Demo series (removed 2026-12-22) and older demo titles; removed only while their videos are placeholders. */
    private const RETIRED_SERIES = [
        'قصر على البوسفور', 'ليل إسطنبول', 'ضباب البحر الأسود', 'فجر الأناضول', 'بيت العائلة', 'الشاهد الأخير',
        'رسائل من طرابزون', 'صيف في بودروم',
    ];

    /** Demo movies (removed 2026-12-22) and older demo titles. */
    private const RETIRED_MOVIES = [
        'صيف في بودروم', 'الطريق الساحلي', 'عشاء العيد', 'ليلة في القصر', 'آخر الفرسان', 'موعد في إزمير',
        'مطاردة في أنطاليا', 'رسالة من أنقرة', 'مقهى على الشاطئ', 'آخر قطار إلى إزمير', 'حديقة الجدة',
    ];

    public function run(): void
    {
        DB::transaction(function () {
            $this->removeRetiredDemoRows();

            foreach (array_keys(self::CATEGORIES) as $index => $slug) {
                [$arabic, $english] = self::CATEGORIES[$slug];
                Category::updateOrCreate(['slug' => $slug], ['name' => $arabic, 'translations' => ['en' => ['name' => $english]], 'position' => $index + 1]);
            }
        });
    }

    private function removeRetiredDemoRows(): void
    {
        Series::whereIn('title', self::RETIRED_SERIES)->with('episodes')->get()
            ->filter(fn (Series $series) => $series->episodes->every(fn (Episode $episode) => $this->isPlaceholder($episode)))
            ->each(function (Series $series) {
                ListItem::where(['listable_type' => 'series', 'listable_id' => $series->id])->delete();
                $this->deleteDemoEpisodes($series->episodes);
                $series->delete();
            });

        Movie::whereIn('title', self::RETIRED_MOVIES)->where('youtube_video_id', 'like', 'demo-%')->get()
            ->each(function (Movie $movie) {
                Play::where(['playable_type' => 'movie', 'playable_id' => $movie->id])->delete();
                ListItem::where(['listable_type' => 'movie', 'listable_id' => $movie->id])->delete();
                WatchProgress::where(['watchable_type' => 'movie', 'watchable_id' => $movie->id])->delete();
                $movie->delete();
            });
    }

    /** Deletes only episodes whose videos are still placeholders, with their plays and watch progress. */
    private function deleteDemoEpisodes($episodes): void
    {
        $ids = collect($episodes)->filter(fn (Episode $episode) => $this->isPlaceholder($episode))->pluck('id');

        Play::where('playable_type', 'episode')->whereIn('playable_id', $ids)->delete();
        WatchProgress::where('watchable_type', 'episode')->whereIn('watchable_id', $ids)->delete();
        Episode::whereIn('id', $ids)->delete();
    }

    private function isPlaceholder(Episode $episode): bool
    {
        return Str::startsWith($episode->trailer_video_id ?? 'demo-', 'demo-')
            && ($episode->youtube_video_id === null || Str::startsWith($episode->youtube_video_id, 'demo-'));
    }
}
