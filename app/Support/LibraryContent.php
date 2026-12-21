<?php

namespace App\Support;

use App\Http\Resources\EpisodeResource;
use App\Http\Resources\MovieResource;
use App\Http\Resources\SeriesResource;
use App\Models\Episode;
use App\Models\Movie;
use App\Models\Series;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The content an account can save ("قائمتي") or watch (progress), by its short type name.
 */
final class LibraryContent
{
    /** What can be saved to "قائمتي". */
    public const LIST_TYPES = ['series', 'movie'];

    /** What has watch progress. */
    public const PROGRESS_TYPES = ['episode', 'movie'];

    /** Types that no longer exist (commercials, removed 2026-12-22); browsers may still hold them, so imports skip them. */
    public const RETIRED_TYPES = ['ad'];

    /**
     * Finds one item or fails with 404.
     */
    public static function findOrFail(string $type, int|string $id): Model
    {
        return self::query($type)->findOrFail($id);
    }

    /**
     * Loads many items at once, with what their cards need.
     *
     * @param  array<string, array<int, int>>  $idsByType  e.g. ['series' => [1, 2], 'movie' => [5]]
     * @return array<string, Collection<int, Model>> keyed by type, then by id
     */
    public static function load(array $idsByType): array
    {
        $loaded = [];
        foreach ($idsByType as $type => $ids) {
            $loaded[$type] = self::query($type)->whereKey(array_unique($ids))->get()->keyBy('id');
        }

        return $loaded;
    }

    public static function resource(Model $model): JsonResource
    {
        return match (true) {
            $model instanceof Series => new SeriesResource($model),
            $model instanceof Movie => new MovieResource($model),
            $model instanceof Episode => new EpisodeResource($model),
        };
    }

    /**
     * @return Builder<Model>
     */
    private static function query(string $type): Builder
    {
        return match ($type) {
            'series' => Series::query()->withListingData(),
            'movie' => Movie::query()->with('category'),
            'episode' => Episode::query()->with('series'),
        };
    }
}
