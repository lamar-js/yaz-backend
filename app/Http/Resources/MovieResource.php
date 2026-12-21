<?php

namespace App\Http\Resources;

use App\Http\Resources\Concerns\FlagsNewContent;
use App\Support\MediaUrl;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MovieResource extends JsonResource
{
    use FlagsNewContent;

    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->translated('title'),
            'titles' => $this->titles(),
            'description' => $this->translated('description'),
            'poster' => MediaUrl::from($this->poster),
            'backdrop' => MediaUrl::from($this->backdrop),
            'youtube_video_id' => $this->youtube_video_id,
            'year' => $this->year,
            'rating' => $this->rating,
            'age_rating' => $this->age_rating,
            'duration_minutes' => $this->duration_minutes,
            'cast' => $this->translated('cast'),
            'director' => $this->translated('director'),
            'language' => $this->translated('language'),
            // Its Arabic language note says «مترجم» when the videos carry Arabic subtitles.
            'arabic_subtitles' => str_contains((string) $this->language, 'مترجم'),
            'tags' => $this->translated('tags') ?? [],
            'is_featured' => (bool) $this->is_featured,
            'is_new' => $this->isNew(),
            'category' => CategoryResource::make($this->whenLoaded('category')),
        ];
    }
}
