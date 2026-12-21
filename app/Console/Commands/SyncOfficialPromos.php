<?php

namespace App\Console\Commands;

use App\Models\Series;
use App\Support\OfficialPromoSync;
use App\Support\OfficialSeries;
use Illuminate\Console\Command;
use Throwable;

/**
 * Checks the official promo playlists in database/data/official-series.json ("auto_promos") and adds each
 * new episode with its promo. Runs hourly (routes/console.php).
 */
class SyncOfficialPromos extends Command
{
    protected $signature = 'promos:sync';

    protected $description = 'Add new episodes and their promos from the broadcasters\' official YouTube promo playlists';

    public function handle(OfficialPromoSync $sync): int
    {
        $ok = true;

        foreach (OfficialSeries::all() as $item) {
            if (! isset($item['auto_promos'])) {
                continue;
            }

            $series = Series::where('title', $item['title'])->first();
            if ($series === null) {
                $this->warn("{$item['title']}: not in the database yet (run OfficialSeriesSeeder).");

                continue;
            }

            try {
                $added = $sync->sync($series, $item['auto_promos']);
            } catch (Throwable $exception) {
                $this->error("{$item['title']}: {$exception->getMessage()}");
                $ok = false;

                continue;
            }

            foreach ($added as $episode) {
                $this->info(sprintf('%s: episode %d, promo %s, airs %s', $item['title'], $episode->episode_number, $episode->trailer_video_id, $episode->air_date?->toIso8601String()));
            }
            if ($added === []) {
                $this->line("{$item['title']}: no new promos.");
            }
        }

        return $ok ? self::SUCCESS : self::FAILURE;
    }
}
