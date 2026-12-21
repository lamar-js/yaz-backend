<?php

namespace App\Http\Resources;

use App\Http\Resources\Concerns\FlagsNewContent;
use App\Support\MediaUrl;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Carbon;

class SeriesResource extends JsonResource
{
    use FlagsNewContent;

    /** A series shows «حلقة جديدة» for this many days after an episode comes out. */
    private const NEW_EPISODE_DAYS = 7;

    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->translated('title'),
            'titles' => $this->titles(),
            'description' => $this->translated('description'),
            'poster' => MediaUrl::from($this->poster),
            'backdrop' => MediaUrl::from($this->backdrop),
            'status' => $this->status,
            'year' => $this->year,
            'rating' => $this->rating,
            'age_rating' => $this->age_rating,
            'cast' => $this->translated('cast'),
            'director' => $this->translated('director'),
            'language' => $this->translated('language'),
            // Its Arabic language note says «مترجم» when the videos carry Arabic subtitles.
            'arabic_subtitles' => str_contains((string) $this->language, 'مترجم'),
            'tags' => $this->translated('tags') ?? [],
            'is_featured' => (bool) $this->is_featured,
            'is_new' => $this->isNew(),
            'category' => CategoryResource::make($this->whenLoaded('category')),
            'episodes_count' => $this->whenCounted('episodes'),
            'seasons_count' => $this->whenHas('seasons_count', fn ($value) => (int) $value),
            'has_new_episode' => $this->whenHas('last_episode_at', fn ($value) => $value !== null && Carbon::parse($value)->gte(now()->subDays(self::NEW_EPISODE_DAYS))),
            'next_air_date' => $this->whenHas('next_air_date', fn ($value) => $value ? Carbon::parse($value)->toIso8601String() : null),
            'episodes' => EpisodeResource::collection($this->whenLoaded('episodes')),
        ];
    }
}
