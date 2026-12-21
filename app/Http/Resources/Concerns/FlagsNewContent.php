<?php

namespace App\Http\Resources\Concerns;

trait FlagsNewContent
{
    /** Content counts as new (the «جديد» badge) for this many days after it is added. */
    private const NEW_FOR_DAYS = 14;

    protected function isNew(): bool
    {
        return (bool) $this->created_at?->gte(now()->subDays(self::NEW_FOR_DAYS));
    }
}
