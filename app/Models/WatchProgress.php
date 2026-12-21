<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Where an account stopped in an episode, movie or ad. updated_at is when it was last watched.
 */
#[Fillable(['watchable_type', 'watchable_id', 'position_seconds', 'duration_seconds'])]
class WatchProgress extends Model
{
    /** Watched this share of it: counts as finished (the end credits may be skipped). Same as the web app. */
    public const WATCHED_RATIO = 0.92;

    protected $table = 'watch_progress';

    protected function casts(): array
    {
        return [
            'position_seconds' => 'integer',
            'duration_seconds' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function watchable(): MorphTo
    {
        return $this->morphTo();
    }

    #[Scope]
    protected function watched(Builder $query): void
    {
        $query->whereRaw('position_seconds >= duration_seconds * ?', [self::WATCHED_RATIO]);
    }
}
