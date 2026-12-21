<?php

namespace App\Models;

use Database\Factories\PlayFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

#[Fillable(['playable_type', 'playable_id', 'user_id', 'created_at'])]
class Play extends Model
{
    /** @use HasFactory<PlayFactory> */
    use HasFactory;

    public const UPDATED_AT = null;

    /** Plays newer than this many days count toward "most watched this week". */
    public const TRENDING_DAYS = 7;

    public function playable(): MorphTo
    {
        return $this->morphTo();
    }
}
