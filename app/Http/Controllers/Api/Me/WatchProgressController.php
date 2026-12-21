<?php

namespace App\Http\Controllers\Api\Me;

use App\Http\Controllers\Controller;
use App\Models\Episode;
use App\Support\LibraryContent;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;

/**
 * Where the account stopped in an episode, movie or ad. The player sends it every few seconds.
 */
class WatchProgressController extends Controller
{
    public function update(Request $request, string $type, int $id): JsonResponse
    {
        $validated = $request->validate([
            'position' => ['required', 'numeric', 'min:0', 'max:86400'],
            'duration' => ['required', 'numeric', 'gt:0', 'max:86400'],
        ]);

        $content = LibraryContent::findOrFail($type, $id);
        if ($content instanceof Episode && ! $content->isReleased()) {
            throw ValidationException::withMessages(['id' => __('لم تُعرض هذه الحلقة بعد.')]);
        }

        $entry = $request->user()->watchProgress()->firstOrNew(['watchable_type' => $type, 'watchable_id' => $id]);
        LibraryController::fill($entry, $validated['position'], $validated['duration'], now())->save();

        return response()->json(['data' => [
            'type' => $type,
            'id' => $id,
            'position' => $entry->position_seconds,
            'duration' => $entry->duration_seconds,
            'updated_at' => $entry->updated_at->toIso8601String(),
        ]]);
    }

    /**
     * Removes it from "continue watching" and the history.
     */
    public function destroy(Request $request, string $type, int $id): Response
    {
        $request->user()->watchProgress()->where(['watchable_type' => $type, 'watchable_id' => $id])->delete();

        return response()->noContent();
    }
}
