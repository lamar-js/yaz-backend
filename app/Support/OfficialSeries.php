<?php

namespace App\Support;

use Illuminate\Support\Facades\File;

/**
 * The real series listed in database/data/official-series.json.
 */
final class OfficialSeries
{
    /**
     * @return list<array<string, mixed>>
     */
    public static function all(): array
    {
        return json_decode(File::get(database_path('data/official-series.json')), true, flags: JSON_THROW_ON_ERROR)['series'];
    }
}
