<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * A series, movie or ad saved to an account's "قائمتي". created_at is when it was saved.
 */
#[Fillable(['listable_type', 'listable_id'])]
class ListItem extends Model
{
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function listable(): MorphTo
    {
        return $this->morphTo();
    }
}
