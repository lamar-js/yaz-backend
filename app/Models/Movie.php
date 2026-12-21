<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Database\Factories\MovieFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'category_id', 'title', 'description', 'poster', 'youtube_video_id',
    'backdrop', 'year', 'rating', 'age_rating', 'cast', 'director', 'language', 'tags', 'is_featured', 'duration_minutes', 'translations',
])]
class Movie extends Model
{
    /** @use HasFactory<MovieFactory> */
    use HasFactory, HasTranslations;

    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'rating' => 'float',
            'tags' => 'array',
            'translations' => 'array',
            'is_featured' => 'boolean',
            'duration_minutes' => 'integer',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * Most played in the last week first.
     */
    #[Scope]
    protected function trending(Builder $query): void
    {
        $query->orderByDesc(
            Play::query()
                ->selectRaw('count(*)')
                ->where('playable_type', 'movie')
                ->whereColumn('playable_id', 'movies.id')
                ->where('created_at', '>=', now()->subDays(Play::TRENDING_DAYS))
        );
    }
}
