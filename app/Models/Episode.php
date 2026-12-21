<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Database\Factories\EpisodeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'series_id', 'title', 'season_number', 'episode_number', 'part', 'youtube_video_id', 'trailer_video_id', 'air_date',
    'description', 'duration_minutes', 'thumbnail', 'translations',
])]
class Episode extends Model
{
    /** @use HasFactory<EpisodeFactory> */
    use HasFactory, HasTranslations;

    protected function casts(): array
    {
        return [
            'season_number' => 'integer',
            'episode_number' => 'integer',
            'part' => 'integer',
            'duration_minutes' => 'integer',
            'air_date' => 'datetime',
            'translations' => 'array',
        ];
    }

    public function series(): BelongsTo
    {
        return $this->belongsTo(Series::class);
    }

    /**
     * An episode is released when it has no air date or its air date has arrived.
     */
    public function isReleased(): bool
    {
        return $this->air_date === null || $this->air_date->lte(now());
    }

    /**
     * Episodes that are out: no air date, or it has arrived.
     */
    #[Scope]
    protected function released(Builder $query): void
    {
        $query->where(fn (Builder $q) => $q->whereNull('air_date')->orWhere('air_date', '<=', now()));
    }

    /**
     * Episodes whose air date is still in the future (only their promo is out).
     */
    #[Scope]
    protected function upcoming(Builder $query): void
    {
        $query->where('air_date', '>', now());
    }
}
