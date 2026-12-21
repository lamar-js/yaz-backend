<?php

namespace App\Http\Controllers\Api\Me;

use App\Http\Controllers\Controller;
use App\Models\Episode;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The three numbers on the profile card.
 */
class StatsController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $user = $request->user();
        $watchedEpisodes = $user->watchProgress()->watched()->where('watchable_type', 'episode');

        return response()->json(['data' => [
            'completed_series' => $this->completedSeries((clone $watchedEpisodes)->pluck('watchable_id')->all()),
            'list_count' => $user->listItems()->count(),
            'episodes_this_month' => (clone $watchedEpisodes)->where('updated_at', '>=', now()->startOfMonth())->count(),
        ]]);
    }

    /**
     * Series whose every released episode has been watched to the end.
     *
     * @param  array<int, int>  $watchedEpisodeIds
     */
    private function completedSeries(array $watchedEpisodeIds): int
    {
        $watched = Episode::query()->released()->whereKey($watchedEpisodeIds)
            ->selectRaw('series_id, count(*) as total')->groupBy('series_id')->pluck('total', 'series_id');

        if ($watched->isEmpty()) {
            return 0;
        }

        $released = Episode::query()->released()->whereIn('series_id', $watched->keys())
            ->selectRaw('series_id, count(*) as total')->groupBy('series_id')->pluck('total', 'series_id');

        return $watched->filter(fn ($count, $seriesId) => $count >= ($released[$seriesId] ?? PHP_INT_MAX))->count();
    }
}
