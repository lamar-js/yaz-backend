<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\EpisodeResource;
use App\Models\Episode;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Episodes whose promo is out but which have not aired yet, soonest first.
 */
class UpcomingEpisodeController extends Controller
{
    public function __invoke(): AnonymousResourceCollection
    {
        $episodes = Episode::query()
            ->upcoming()
            ->whereNotNull('trailer_video_id')
            ->with('series')
            ->orderBy('air_date')
            ->get();

        return EpisodeResource::collection($episodes);
    }
}
