<?php

namespace App\Http\Resources;

use App\Support\MediaUrl;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EpisodeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $released = $this->isReleased();

        return [
            'id' => $this->id,
            'series_id' => $this->series_id,
            'title' => $this->translated('title'),
            'season_number' => $this->season_number,
            'episode_number' => $this->episode_number,
            'part' => $this->part,
            'description' => $this->translated('description'),
            'duration_minutes' => $this->duration_minutes,
            'thumbnail' => MediaUrl::from($this->thumbnail),
            'status' => $released ? 'released' : 'upcoming',
            'air_date' => $this->air_date?->toIso8601String(),
            'trailer_video_id' => $this->trailer_video_id,
            // The episode video stays hidden until its air date; only the promo is public before that.
            'youtube_video_id' => $released ? $this->youtube_video_id : null,
            'series' => $this->whenLoaded('series', fn () => [
                'id' => $this->series->id,
                'title' => $this->series->translated('title'),
                'titles' => $this->series->titles(),
                'poster' => MediaUrl::from($this->series->poster),
                'backdrop' => MediaUrl::from($this->series->backdrop),
            ]),
        ];
    }
}
