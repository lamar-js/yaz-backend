<?php

use App\Http\Controllers\Api\Account\PasswordController;
use App\Http\Controllers\Api\Account\PreferencesController;
use App\Http\Controllers\Api\Account\ProfileController;
use App\Http\Controllers\Api\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Api\Auth\CurrentUserController;
use App\Http\Controllers\Api\Auth\NewPasswordController;
use App\Http\Controllers\Api\Auth\PasswordResetLinkController;
use App\Http\Controllers\Api\Auth\RegisteredUserController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\HomeController;
use App\Http\Controllers\Api\Me\LibraryController;
use App\Http\Controllers\Api\Me\ListItemController;
use App\Http\Controllers\Api\Me\StatsController;
use App\Http\Controllers\Api\Me\WatchProgressController;
use App\Http\Controllers\Api\MovieController;
use App\Http\Controllers\Api\PlayController;
use App\Http\Controllers\Api\PromoController;
use App\Http\Controllers\Api\SearchController;
use App\Http\Controllers\Api\SeriesController;
use App\Http\Controllers\Api\UpcomingEpisodeController;
use App\Support\LibraryContent;
use Illuminate\Support\Facades\Route;

Route::get('/home', HomeController::class);
Route::get('/search', SearchController::class);
Route::get('/categories', [CategoryController::class, 'index']);

Route::get('/series', [SeriesController::class, 'index']);
Route::get('/series/{series}', [SeriesController::class, 'show']);

Route::get('/movies', [MovieController::class, 'index']);
Route::get('/movies/{movie}', [MovieController::class, 'show']);

Route::get('/promos', PromoController::class);

Route::get('/episodes/upcoming', UpcomingEpisodeController::class);

Route::post('/plays', [PlayController::class, 'store'])->middleware('throttle:60,1');

// Accounts. The web app signs in with a session cookie (Sanctum); call /sanctum/csrf-cookie first.
Route::get('/user', CurrentUserController::class);
Route::post('/register', [RegisteredUserController::class, 'store'])->middleware('throttle:10,1');
Route::post('/login', [AuthenticatedSessionController::class, 'store']);
Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->middleware('auth:sanctum');
Route::post('/forgot-password', [PasswordResetLinkController::class, 'store'])->middleware('throttle:6,1');
Route::post('/reset-password', [NewPasswordController::class, 'store'])->middleware('throttle:6,1');

Route::middleware('auth:sanctum')->group(function () {
    // The profile screen.
    Route::patch('/user', [ProfileController::class, 'update']);
    Route::patch('/user/preferences', [PreferencesController::class, 'update']);
    Route::put('/user/password', [PasswordController::class, 'update'])->middleware('throttle:6,1');

    // "قائمتي" and watch progress, kept with the account.
    Route::prefix('me')->group(function () {
        Route::get('/library', [LibraryController::class, 'index']);
        Route::post('/library/import', [LibraryController::class, 'import'])->middleware('throttle:10,1');
        Route::get('/stats', StatsController::class);

        Route::put('/list/{type}/{id}', [ListItemController::class, 'update'])->whereIn('type', LibraryContent::LIST_TYPES)->whereNumber('id');
        Route::delete('/list/{type}/{id}', [ListItemController::class, 'destroy'])->whereIn('type', LibraryContent::LIST_TYPES)->whereNumber('id');

        Route::put('/progress/{type}/{id}', [WatchProgressController::class, 'update'])
            ->whereIn('type', LibraryContent::PROGRESS_TYPES)->whereNumber('id')->middleware('throttle:120,1');
        Route::delete('/progress/{type}/{id}', [WatchProgressController::class, 'destroy'])
            ->whereIn('type', LibraryContent::PROGRESS_TYPES)->whereNumber('id');
    });
});
