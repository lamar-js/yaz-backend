<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\EpisodeResource;
use App\Support\EpisodePromos;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * The «الإعلانات» section: the newest promo of each series.
 */
class PromoController extends Controller
{
    public function __invoke(Request $request): AnonymousResourceCollection
    {
        $validated = $request->validate([
            'category' => ['nullable', 'string', 'max:255'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        return EpisodeResource::collection(EpisodePromos::latestPerSeries(
            category: $validated['category'] ?? null,
            limit: isset($validated['limit']) ? (int) $validated['limit'] : null,
        ));
    }
}
