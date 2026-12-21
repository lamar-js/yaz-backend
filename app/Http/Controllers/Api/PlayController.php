<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Episode;
use App\Models\Play;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Records that an episode or movie started playing.
 */
class PlayController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'type' => ['required', 'in:episode,movie'],
            'id' => ['required', 'integer'],
        ]);

        $playable = Relation::getMorphedModel($validated['type'])::find($validated['id']);

        if ($playable === null) {
            throw ValidationException::withMessages(['id' => 'The selected content does not exist.']);
        }

        if ($playable instanceof Episode && ! $playable->isReleased()) {
            throw ValidationException::withMessages(['id' => 'This episode has not aired yet.']);
        }

        $play = Play::create([
            'playable_type' => $validated['type'],
            'playable_id' => $playable->getKey(),
            'user_id' => $request->user()?->getKey(),
        ]);

        return response()->json(['data' => ['id' => $play->id]], 201);
    }
}
