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
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Title search across series, movies, episode promos (by their series' title) and released episodes
 * (by their own title, such as a lesson's topic).
 */
class SearchController extends Controller
{
    private const PER_TYPE = 20;

    public function __invoke(Request $request): JsonResponse
    {
        $term = $request->validate(['q' => ['required', 'string', 'min:2', 'max:100']])['q'];
        $like = '%'.trim($term).'%';

        return response()->json(['data' => [
            'series' => SeriesResource::collection(
                Series::query()->withListingData()->titleLike($like)->latest()->limit(self::PER_TYPE)->get()
            ),
            'movies' => MovieResource::collection(
                Movie::query()->with('category')->titleLike($like)->latest()->limit(self::PER_TYPE)->get()
            ),
            'promos' => EpisodeResource::collection(
                EpisodePromos::latestPerSeries(titleLike: $like, limit: self::PER_TYPE)
            ),
            'episodes' => EpisodeResource::collection(
                Episode::query()->with('series')->released()->whereNotNull('youtube_video_id')->titleLike($like)
                    ->orderBy('series_id')->orderBy('season_number')->orderBy('episode_number')->orderBy('part')
                    ->limit(self::PER_TYPE)->get()
            ),
        ]]);
    }
}
