<?php

namespace App\Support;

use App\Models\Episode;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * «الإعلانات»: promos announcing a series' new episode. Each series shows only its newest promo
 * (an upcoming episode's promo comes first), newest first.
 */
final class EpisodePromos
{
    /**
     * @param  string|null  $category  series category slug
     * @param  string|null  $titleLike  a LIKE pattern matched against the series title
     * @return Collection<int, Episode> with their series loaded
     */
    public static function latestPerSeries(?string $category = null, ?string $titleLike = null, ?int $limit = null): Collection
    {
        $ids = Episode::query()
            ->whereNotNull('trailer_video_id')
            ->when($category, fn (Builder $query, string $slug) => $query->whereHas('series.category', fn (Builder $q) => $q->where('slug', $slug)))
            ->when($titleLike, fn (Builder $query, string $like) => $query->whereHas('series', fn (Builder $q) => $q->titleLike($like)))
            ->orderByDesc('air_date')
            ->orderByDesc('id')
            ->get(['id', 'series_id'])
            ->unique('series_id')
            ->when($limit, fn ($episodes, int $count) => $episodes->take($count))
            ->pluck('id');

        return Episode::query()
            ->with('series')
            ->whereKey($ids)
            ->get()
            ->sortBy(fn (Episode $episode) => $ids->search($episode->id))
            ->values();
    }
}
