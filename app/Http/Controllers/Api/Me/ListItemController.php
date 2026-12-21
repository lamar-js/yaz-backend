<?php

namespace App\Http\Controllers\Api\Me;

use App\Http\Controllers\Controller;
use App\Support\LibraryContent;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Saves to and removes from "قائمتي".
 */
class ListItemController extends Controller
{
    public function update(Request $request, string $type, int $id): JsonResponse
    {
        LibraryContent::findOrFail($type, $id);

        $item = $request->user()->listItems()->firstOrCreate(['listable_type' => $type, 'listable_id' => $id]);

        return response()->json([
            'data' => ['type' => $type, 'id' => $id, 'added_at' => $item->created_at->toIso8601String()],
        ], $item->wasRecentlyCreated ? 201 : 200);
    }

    public function destroy(Request $request, string $type, int $id): Response
    {
        $request->user()->listItems()->where(['listable_type' => $type, 'listable_id' => $id])->delete();

        return response()->noContent();
    }
}
