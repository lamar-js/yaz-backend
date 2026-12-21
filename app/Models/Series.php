<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Database\Factories\SeriesFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'category_id', 'title', 'description', 'poster', 'status',
    'backdrop', 'year', 'rating', 'age_rating', 'cast', 'director', 'language', 'tags', 'is_featured', 'translations',
])]
class Series extends Model
{
    /** @use HasFactory<SeriesFactory> */
    use HasFactory, HasTranslations;

    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'rating' => 'float',
            'tags' => 'array',
            'translations' => 'array',
            'is_featured' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function episodes(): HasMany
    {
        return $this->hasMany(Episode::class)->orderBy('season_number')->orderBy('episode_number')->orderBy('part');
    }

    /**
     * Everything a series card or page shows: category, episode and season counts,
     * next air date, and when its latest episode came out.
     */
    #[Scope]
    protected function withListingData(Builder $query): void
    {
        $query->with('category')
            // A lesson uploaded in parts counts once (its part 1).
            ->withCount(['episodes' => fn ($q) => $q->where('part', '<=', 1)])
            ->withMax('episodes as seasons_count', 'season_number')
            ->withMin(['episodes as next_air_date' => fn ($q) => $q->upcoming()], 'air_date')
            ->withMax(['episodes as last_episode_at' => fn ($q) => $q->released()->whereNotNull('youtube_video_id')], 'air_date');
    }

    /**
     * Most played first, counting plays of the series' episodes in the last week.
     */
    #[Scope]
    protected function trending(Builder $query): void
    {
        $query->orderByDesc(
            Play::query()
                ->selectRaw('count(*)')
                ->join('episodes', 'episodes.id', '=', 'plays.playable_id')
                ->where('plays.playable_type', 'episode')
                ->whereColumn('episodes.series_id', 'series.id')
                ->where('plays.created_at', '>=', now()->subDays(Play::TRENDING_DAYS))
        );
    }
}
