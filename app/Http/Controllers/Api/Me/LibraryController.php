<?php

namespace App\Http\Controllers\Api\Me;

use App\Http\Controllers\Controller;
use App\Models\Episode;
use App\Models\ListItem;
use App\Models\User;
use App\Models\WatchProgress;
use App\Support\LibraryContent;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Everything an account saved and watched, in one response, so the web app can show it offline-first.
 */
class LibraryController extends Controller
{
    /** The most recent progress entries returned (history beyond this is kept but not sent). */
    private const PROGRESS_LIMIT = 200;

    private const IMPORT_LIMIT = 500;

    public function index(Request $request): JsonResponse
    {
        return response()->json(['data' => $this->library($request)]);
    }

    /**
     * Merges what was saved in the browser before signing in. Saved items are added;
     * progress replaces the account's only when it is newer. Missing content and retired types are skipped.
     */
    public function import(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'list' => ['sometimes', 'array', 'max:'.self::IMPORT_LIMIT],
            'list.*.type' => ['required', 'in:'.implode(',', [...LibraryContent::LIST_TYPES, ...LibraryContent::RETIRED_TYPES])],
            'list.*.id' => ['required', 'integer'],
            'list.*.added_at' => ['nullable', 'integer'],
            'progress' => ['sometimes', 'array', 'max:'.self::IMPORT_LIMIT],
            'progress.*.type' => ['required', 'in:'.implode(',', [...LibraryContent::PROGRESS_TYPES, ...LibraryContent::RETIRED_TYPES])],
            'progress.*.id' => ['required', 'integer'],
            'progress.*.position' => ['required', 'numeric', 'min:0', 'max:86400'],
            'progress.*.duration' => ['required', 'numeric', 'gt:0', 'max:86400'],
            'progress.*.updated_at' => ['nullable', 'integer'],
        ]);

        $user = $request->user();
        $list = collect($validated['list'] ?? [])->whereIn('type', LibraryContent::LIST_TYPES);
        $progress = collect($validated['progress'] ?? [])->whereIn('type', LibraryContent::PROGRESS_TYPES);
        $content = LibraryContent::load(
            $list->concat($progress)->groupBy('type')->map(fn ($items) => $items->pluck('id')->all())->all()
        );

        DB::transaction(function () use ($user, $list, $progress, $content) {
            $this->importList($user, $list->all(), $content);
            $this->importProgress($user, $progress->all(), $content);
        });

        return $this->index($request);
    }

    /**
     * @param  array<int, array{type: string, id: int, added_at?: int|null}>  $items
     * @param  array<string, Collection<int, Model>>  $content
     */
    private function importList(User $user, array $items, array $content): void
    {
        $saved = $user->listItems()->get()->map(fn (ListItem $item) => "{$item->listable_type}:{$item->listable_id}")->flip();

        foreach ($items as $item) {
            $key = "{$item['type']}:{$item['id']}";
            if ($saved->has($key) || ! isset($content[$item['type']][$item['id']])) {
                continue;
            }

            $entry = $user->listItems()->make(['listable_type' => $item['type'], 'listable_id' => $item['id']]);
            $entry->created_at = $entry->updated_at = self::pastTime($item['added_at'] ?? null);
            $entry->save();
            $saved[$key] = true;
        }
    }

    /**
     * @param  array<int, array{type: string, id: int, position: float|int, duration: float|int, updated_at?: int|null}>  $items
     * @param  array<string, Collection<int, Model>>  $content
     */
    private function importProgress(User $user, array $items, array $content): void
    {
        foreach ($items as $item) {
            $model = $content[$item['type']][$item['id']] ?? null;
            if ($model === null || ($model instanceof Episode && ! $model->isReleased())) {
                continue;
            }

            $watchedAt = self::pastTime($item['updated_at'] ?? null);
            $entry = $user->watchProgress()->firstOrNew(['watchable_type' => $item['type'], 'watchable_id' => $item['id']]);
            if ($entry->exists && $entry->updated_at->gte($watchedAt)) {
                continue;
            }

            self::fill($entry, $item['position'], $item['duration'], $watchedAt)->save();
        }
    }

    /**
     * Sets position and duration (whole seconds, position never past the end) and when it was watched.
     */
    public static function fill(WatchProgress $entry, float|int $position, float|int $duration, Carbon $watchedAt): WatchProgress
    {
        $duration = max(1, (int) round($duration));

        return $entry->forceFill([
            'position_seconds' => min((int) floor($position), $duration),
            'duration_seconds' => $duration,
            'updated_at' => $watchedAt,
        ]);
    }

    /** A browser timestamp (milliseconds), never in the future; now when missing. */
    private static function pastTime(?int $milliseconds): Carbon
    {
        $time = $milliseconds ? Carbon::createFromTimestampMs($milliseconds) : now();

        return $time->isFuture() ? now() : $time;
    }

    /**
     * @return array{list: array<int, array<string, mixed>>, progress: array<int, array<string, mixed>>}
     */
    private function library(Request $request): array
    {
        $user = $request->user();
        $list = $user->listItems()->latest()->orderByDesc('id')->get();
        $progress = $user->watchProgress()->latest('updated_at')->orderByDesc('id')->limit(self::PROGRESS_LIMIT)->get();

        $ids = [];
        foreach ($list as $item) {
            $ids[$item->listable_type][] = $item->listable_id;
        }
        foreach ($progress as $entry) {
            $ids[$entry->watchable_type][] = $entry->watchable_id;
        }
        $content = LibraryContent::load($ids);
        $item = fn (string $type, int $id) => isset($content[$type][$id])
            ? LibraryContent::resource($content[$type][$id])->resolve($request)
            : null;

        return [
            'list' => $list
                ->map(fn (ListItem $entry) => [
                    'type' => $entry->listable_type,
                    'id' => $entry->listable_id,
                    'added_at' => $entry->created_at->toIso8601String(),
                    'item' => $item($entry->listable_type, $entry->listable_id),
                ])
                ->filter(fn (array $entry) => $entry['item'] !== null)
                ->values()
                ->all(),
            'progress' => $progress
                ->map(fn (WatchProgress $entry) => [
                    'type' => $entry->watchable_type,
                    'id' => $entry->watchable_id,
                    'position' => $entry->position_seconds,
                    'duration' => $entry->duration_seconds,
                    'updated_at' => $entry->updated_at->toIso8601String(),
                    'item' => $item($entry->watchable_type, $entry->watchable_id),
                ])
                ->filter(fn (array $entry) => $entry['item'] !== null)
                ->values()
                ->all(),
        ];
    }
}
