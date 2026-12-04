<?php

namespace App\Http\Middleware;

use App\Models\Site;
use App\Support\UserPreferences;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Data every page receives.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();

        return [
            ...parent::share($request),
            'app' => [
                'name' => config('app.name'),
                'version' => (string) config('app.version'),
            ],
            'auth' => [
                'user' => $user === null ? null : [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $user->role?->value,
                    'is_admin' => $user->isAdmin(),
                    'locale' => $user->preferredLocale(),
                    'timezone' => $user->timezone ?: 'UTC',
                    'two_factor_enabled' => $user->hasEnabledTwoFactorAuthentication(),
                ],
            ],
            'locale' => app()->getLocale(),
            'locales' => UserPreferences::LOCALES,
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
                'warning' => fn () => $request->session()->get('warning'),
            ],
            // The sites the sidebar and the command palette list: only the ones the viewer may open.
            'sites' => fn () => $user === null ? [] : $user->accessibleSitesQuery()
                ->get(['id', 'name', 'public_key'])
                ->sortBy(fn (Site $site): string => $site->name, SORT_NATURAL | SORT_FLAG_CASE)
                ->map(fn (Site $site): array => ['name' => $site->name, 'key' => $site->public_key])
                ->values()
                ->all(),
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }
}
