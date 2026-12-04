<?php

namespace App\Http\Responses;

use Illuminate\Http\JsonResponse;
use Inertia\Inertia;
use Laravel\Fortify\Contracts\LogoutResponse as LogoutResponseContract;
use Laravel\Fortify\Fortify;
use Symfony\Component\HttpFoundation\Response;

/**
 * After signing out here, people who came through a provider set up for it are signed out there too.
 */
class LogoutResponse implements LogoutResponseContract
{
    /** Request attribute where the address of the provider's end-session page is left during logout. */
    public const string END_SESSION_URL = 'sso.end_session_url';

    public function toResponse($request): Response
    {
        $providerUrl = $request->attributes->get(self::END_SESSION_URL);

        if (is_string($providerUrl) && $providerUrl !== '') {
            return Inertia::location($providerUrl);
        }

        return $request->wantsJson()
            ? new JsonResponse('', 204)
            : redirect(Fortify::redirects('logout', '/'));
    }
}
