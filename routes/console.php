<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// New episode promos for «الإعلانات» from the official promo playlists (database/data/official-series.json).
Schedule::command('promos:sync')->hourly()->withoutOverlapping()->appendOutputTo(storage_path('logs/promos-sync.log'));
