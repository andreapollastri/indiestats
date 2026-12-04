<?php

use App\Api\TokenAbility;
use App\Http\Controllers\Api\V1\ExportController;
use App\Http\Controllers\Api\V1\GoalController;
use App\Http\Controllers\Api\V1\MeController;
use App\Http\Controllers\Api\V1\OpenApiController;
use App\Http\Controllers\Api\V1\SiteController;
use App\Http\Controllers\Api\V1\StatsController;
use App\Http\Controllers\Api\V1\UserController;
use App\Http\Middleware\SetUserPreferences;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| REST API, version 1
|--------------------------------------------------------------------------
|
| Reached with a personal access token (Settings → API tokens) in the
| `Authorization: Bearer …` header. Each route asks for one ability; a token
| never does more than its owner may do in the interface. The description of
| every route is at /api/v1/openapi.json.
|
*/

Route::prefix('v1')->name('api.v1.')->group(function (): void {
    Route::get('openapi.json', OpenApiController::class)->name('openapi');

    Route::middleware(['auth:sanctum', SetUserPreferences::class, 'throttle:api'])->group(function (): void {
        Route::get('me', MeController::class)->name('me');

        $read = 'ability:'.TokenAbility::StatsRead;
        $write = 'ability:'.TokenAbility::SitesWrite;
        $exports = 'ability:'.TokenAbility::ExportsWrite;

        Route::get('sites', [SiteController::class, 'index'])->middleware($read)->name('sites.index');
        Route::post('sites', [SiteController::class, 'store'])->middleware($write)->name('sites.store');

        Route::prefix('sites/{site}')->whereUuid('site')->name('sites.')->group(function () use ($read, $write, $exports): void {
            Route::get('/', [SiteController::class, 'show'])->middleware($read)->name('show');
            Route::match(['put', 'patch'], '/', [SiteController::class, 'update'])->middleware($write)->name('update');
            Route::delete('/', [SiteController::class, 'destroy'])->middleware($write)->name('destroy');

            Route::middleware($read)->group(function (): void {
                Route::get('summary', [StatsController::class, 'summary'])->name('summary');
                Route::get('timeseries', [StatsController::class, 'timeseries'])->name('timeseries');
                Route::get('breakdowns/{dimension}', [StatsController::class, 'breakdown'])->name('breakdowns');
                Route::get('countries', [StatsController::class, 'countries'])->name('countries');
                Route::get('events', [StatsController::class, 'events'])->name('events');
                Route::get('realtime', [StatsController::class, 'realtime'])->name('realtime');
                Route::get('filter-options/{filter}', [StatsController::class, 'filterOptions'])->name('filter-options');
                Route::get('goals', [GoalController::class, 'index'])->name('goals.index');
            });

            Route::post('goals', [GoalController::class, 'store'])->middleware($write)->name('goals.store');
            Route::delete('goals/{goal}', [GoalController::class, 'destroy'])->middleware($write)->whereNumber('goal')->name('goals.destroy');

            Route::middleware($exports)->group(function (): void {
                Route::post('exports', [ExportController::class, 'store'])->middleware('throttle:10,1')->name('exports.store');
                Route::get('exports/{export}', [ExportController::class, 'show'])->whereUuid('export')->name('exports.show');
                Route::get('exports/{export}/download', [ExportController::class, 'download'])->whereUuid('export')->name('exports.download');
            });
        });

        Route::middleware('ability:'.TokenAbility::UsersRead)->group(function (): void {
            Route::get('users', [UserController::class, 'index'])->name('users.index');
            Route::get('users/{user}', [UserController::class, 'show'])->whereNumber('user')->name('users.show');
        });

        Route::middleware('ability:'.TokenAbility::UsersWrite)->group(function (): void {
            Route::post('users', [UserController::class, 'store'])->name('users.store');
            Route::match(['put', 'patch'], 'users/{user}', [UserController::class, 'update'])->whereNumber('user')->name('users.update');
            Route::delete('users/{user}', [UserController::class, 'destroy'])->whereNumber('user')->name('users.destroy');
        });
    });
});
