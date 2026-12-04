<?php

namespace App\Http\Middleware;

use App\Support\LocaleResolver;
use App\Support\UserPreferences;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

/**
 * Speaks the language of whoever is signed in (or of the browser, for guests). Also used by the API,
 * after authentication, so country names and messages follow the owner of the token.
 */
class SetUserPreferences
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user !== null) {
            $locale = $user->locale;
            App::setLocale(is_string($locale) && UserPreferences::isAllowedLocale($locale) ? $locale : 'en');
        } elseif ($request->hasSession()) {
            App::setLocale(LocaleResolver::resolveForGuest($request));
        } else {
            App::setLocale(LocaleResolver::fromAcceptLanguage((string) $request->header('Accept-Language', '')));
        }

        Carbon::setLocale(App::getLocale());

        return $next($request);
    }
}
