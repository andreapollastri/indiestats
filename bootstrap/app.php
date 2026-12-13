<?php

use App\Http\Middleware\EnsureUserIsAdmin;
use App\Http\Middleware\EnsureUserMaySignIn;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\HandleTrackingCors;
use App\Http\Middleware\SetUserPreferences;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Laravel\Sanctum\Http\Middleware\CheckAbilities;
use Laravel\Sanctum\Http\Middleware\CheckForAnyAbility;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->encryptCookies(except: ['sidebar_state']);

        $middleware->prependToPriorityList(ThrottleRequests::class, HandleTrackingCors::class);

        $middleware->validateCsrfTokens(except: [
            'collect/*',
        ]);

        $middleware->alias([
            'admin' => EnsureUserIsAdmin::class,
            'abilities' => CheckAbilities::class,
            'ability' => CheckForAnyAbility::class,
        ]);

        $middleware->web(append: [
            SetUserPreferences::class,
            EnsureUserMaySignIn::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // The API and the MCP server answer in JSON whatever the client asked for.
        $exceptions->shouldRenderJsonWhen(fn (Request $request): bool => $request->is('api/*', 'mcp', 'mcp/*') || $request->expectsJson());
    })
    ->withSchedule(function (Schedule $schedule): void {
        $schedule->command('analytics:prune')->dailyAt('02:00');
        $schedule->command('geoip:update')->weekly()->mondays()->at('04:15');
        $schedule->command('dbip-asn:update')->monthlyOn(3, '04:30');
    })
    ->create();
