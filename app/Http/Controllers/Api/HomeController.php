<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\EpisodeResource;
use App\Http\Resources\MovieResource;
use App\Http\Resources\SeriesResource;
use App\Models\Episode;
use App\Models\Movie;
use App\Models\Series;
use App\Support\EpisodePromos;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;

/**
 * Everything the home screen shows except the signed-in user's own rows.
 */
class HomeController extends Controller
{
    private const LATEST_EPISODES = 12;

    /** How many recent episodes to scan for the newest one of each series. */
    private const LATEST_SCAN = 100;

    public function __invoke(): JsonResponse
    {
        $series = fn () => Series::query()->withListingData();

        return response()->json(['data' => [
            'featured' => SeriesResource::collection($series()->where('is_featured', true)->trending()->latest()->latest('id')->limit(5)->get()),
            'trending' => SeriesResource::collection($series()->trending()->latest()->latest('id')->limit(10)->get()),
            'new_series' => SeriesResource::collection($series()->latest()->latest('id')->limit(12)->get()),
            'latest_episodes' => EpisodeResource::collection($this->latestEpisodes()),
            'movies' => MovieResource::collection(Movie::query()->with('category')->latest()->latest('id')->limit(12)->get()),
            'promos' => EpisodeResource::collection(EpisodePromos::latestPerSeries(limit: 8)),
        ]]);
    }

    /**
     * The «أحدث الحلقات» row: the newest playable episode of each series, newest first.
     */
    private function latestEpisodes(): Collection
    {
        return Episode::query()
            ->released()
            ->whereNotNull('air_date')
            ->whereNotNull('youtube_video_id')
            ->orderByDesc('air_date')
            ->orderByDesc('id')
            ->limit(self::LATEST_SCAN)
            ->get()
            ->unique('series_id')
            ->take(self::LATEST_EPISODES)
            ->values()
            ->load('series');
    }
}
