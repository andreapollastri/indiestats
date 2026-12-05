<?php

use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\UpdateController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\EmailCodeController;
use App\Http\Controllers\Auth\PasskeyChallengeController;
use App\Http\Controllers\Auth\SsoController;
use App\Http\Controllers\CollectController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DashboardRealtimeStatsController;
use App\Http\Controllers\GoalController;
use App\Http\Controllers\SiteController;
use App\Http\Controllers\SiteCountryMapController;
use App\Http\Controllers\SiteExportController;
use App\Http\Controllers\SiteFilterOptionsController;
use App\Http\Controllers\SiteRealtimeStatsController;
use App\Http\Controllers\SiteStatsDataTablesController;
use App\Http\Controllers\TrackerController;
use App\Http\Middleware\HandleTrackingCors;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route(auth()->check() ? 'dashboard' : 'login'))->name('home');

// Single sign-on through an OpenID Connect provider (Settings → Single sign-on).
Route::middleware('throttle:30,1')->group(function (): void {
    Route::get('/auth/sso/{provider}', [SsoController::class, 'redirect'])->name('sso.redirect');
    Route::get('/auth/sso/{provider}/callback', [SsoController::class, 'callback'])->name('sso.callback');
});

// The code sent by email after the password, for whoever uses it as second factor.
Route::middleware(['guest', 'throttle:20,1'])->group(function (): void {
    Route::get('/email-code', [EmailCodeController::class, 'show'])->name('email-code.show');
    Route::post('/email-code', [EmailCodeController::class, 'store'])->name('email-code.store');
    Route::post('/email-code/resend', [EmailCodeController::class, 'resend'])->name('email-code.resend');
});

// A passkey or a security key of the same account as the second factor, after the password.
Route::middleware(['guest', 'throttle:two-factor'])->group(function (): void {
    Route::get('/two-factor-challenge/passkey/options', [PasskeyChallengeController::class, 'options'])->name('two-factor.passkey.options');
    Route::post('/two-factor-challenge/passkey', [PasskeyChallengeController::class, 'store'])->name('two-factor.passkey');
});

// Where password managers find how to add and manage the passkeys of IndieStats.
Route::get('/.well-known/passkey-endpoints', fn () => response()->json([
    'enroll' => route('security.edit'),
    'manage' => route('security.edit'),
]))->name('well-known.passkeys');

Route::middleware([HandleTrackingCors::class, 'throttle:300,1'])->group(function (): void {
    Route::options('/collect/pageview', fn () => response('', 204));
    Route::options('/collect/duration', fn () => response('', 204));
    Route::options('/collect/outbound', fn () => response('', 204));
    Route::options('/collect/event', fn () => response('', 204));
    Route::post('/collect/pageview', [CollectController::class, 'pageview']);
    Route::post('/collect/duration', [CollectController::class, 'duration']);
    Route::post('/collect/outbound', [CollectController::class, 'outbound']);
    Route::post('/collect/event', [CollectController::class, 'event']);
});

Route::get('/collect/pixel.gif', [CollectController::class, 'pixel'])
    ->middleware('throttle:300,1');

Route::get('/i/{publicKey}.js', [TrackerController::class, 'script'])
    ->middleware('throttle:600,1')
    ->whereUuid('publicKey');

Route::middleware(['auth', 'admin'])->group(function (): void {
    Route::resource('users', UserController::class)->except(['show']);
    Route::post('users/{user}/second-factor/reset', [UserController::class, 'resetSecondFactor'])
        ->middleware('password.confirm')
        ->name('users.second-factor.reset');

    Route::get('updates', [UpdateController::class, 'index'])->name('updates.index');
    Route::get('updates/status', [UpdateController::class, 'status'])->name('updates.status');
    Route::post('updates/check', [UpdateController::class, 'check'])
        ->middleware('throttle:12,1')
        ->name('updates.check');
    Route::post('updates', [UpdateController::class, 'update'])->name('updates.update');
    Route::put('updates/channel', [UpdateController::class, 'channel'])->name('updates.channel');
    Route::put('updates/automatic', [UpdateController::class, 'automatic'])->name('updates.automatic');

    // Who signed in, who tried, and who changed what.
    Route::get('audit-log', [AuditLogController::class, 'index'])->name('audit.index');
    Route::get('audit-log/export', [AuditLogController::class, 'export'])->middleware('throttle:12,1')->name('audit.export');
});

Route::middleware(['auth'])->group(function (): void {
    Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('dashboard/stats/realtime', DashboardRealtimeStatsController::class)
        ->middleware('throttle:120,1')
        ->name('dashboard.stats.realtime');
    Route::get('sites', [SiteController::class, 'index'])->name('sites.index');
    Route::post('sites', [SiteController::class, 'store'])->name('sites.store');
    Route::put('sites/{site}', [SiteController::class, 'update'])->name('sites.update')->whereUuid('site');
    Route::get('sites/{site}', [SiteController::class, 'show'])->name('sites.show')->whereUuid('site');
    Route::match(['get', 'post'], 'sites/{site}/stats/datatables', SiteStatsDataTablesController::class)->name('sites.stats.datatables')->whereUuid('site');
    Route::get('sites/{site}/stats/country-map', SiteCountryMapController::class)
        ->name('sites.stats.country-map')
        ->whereUuid('site');
    Route::get('sites/{site}/stats/realtime', SiteRealtimeStatsController::class)
        ->middleware('throttle:120,1')
        ->name('sites.stats.realtime')
        ->whereUuid('site');
    Route::get('sites/{site}/stats/filter-options', SiteFilterOptionsController::class)->name('sites.stats.filter-options')->whereUuid('site');
    Route::delete('sites/{site}', [SiteController::class, 'destroy'])->name('sites.destroy')->whereUuid('site');
    Route::post('sites/{site}/goals', [GoalController::class, 'store'])->name('sites.goals.store')->whereUuid('site');
    Route::delete('sites/{site}/goals/{goal}', [GoalController::class, 'destroy'])->name('sites.goals.destroy')->whereUuid('site');

    Route::post('sites/{site}/exports', [SiteExportController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('sites.exports.store')
        ->whereUuid('site');
    Route::get('sites/{site}/exports/{export}/status', [SiteExportController::class, 'status'])
        ->name('sites.exports.status')
        ->whereUuid('site');
    Route::get('sites/{site}/exports/{export}/download', [SiteExportController::class, 'download'])
        ->name('sites.exports.download')
        ->whereUuid('site');
});

require __DIR__.'/settings.php';

/*
| Fortify registers POST /forgot-password without a named throttle middleware; we attach it here.
| refreshNameLookups() is required because the route name lookup may not be populated yet.
*/
Route::getRoutes()->refreshNameLookups();
Route::getRoutes()->getByName('password.email')?->middleware(['throttle:password-reset-email']);
