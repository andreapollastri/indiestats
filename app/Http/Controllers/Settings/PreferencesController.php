<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\PreferencesUpdateRequest;
use App\Support\UserPreferences;
use DateTimeZone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PreferencesController extends Controller
{
    /**
     * Personal preferences: language and timezone (the theme lives in the browser).
     */
    public function edit(Request $request): Response
    {
        $user = $request->user();

        return Inertia::render('settings/preferences', [
            'locales' => UserPreferences::LOCALES,
            'timezones' => DateTimeZone::listIdentifiers(DateTimeZone::ALL),
            'locale' => $user->preferredLocale(),
            'timezone' => $user->timezone ?: 'UTC',
        ]);
    }

    public function update(PreferencesUpdateRequest $request): RedirectResponse
    {
        $request->user()->update($request->validated());

        // The new language applies from the next request.
        app()->setLocale($request->user()->preferredLocale());

        return back()->with('success', __('Preferenze salvate.'));
    }
}
