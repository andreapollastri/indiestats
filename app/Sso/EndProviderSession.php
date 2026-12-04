<?php

namespace App\Sso;

use App\Http\Responses\LogoutResponse;
use App\Models\SsoProvider;
use App\Models\User;
use Illuminate\Auth\Events\Logout;

/**
 * While the session still exists, works out where the provider wants the browser to go to end its
 * own session (RP-initiated logout) and leaves the address for the logout response.
 */
class EndProviderSession
{
    public function handle(Logout $event): void
    {
        $request = request();
        $session = $event->user instanceof User ? SsoSession::of($request, $event->user) : null;

        if ($session === null || blank($session['id_token'])) {
            return;
        }

        $provider = SsoProvider::findUsable($session['provider']);

        if ($provider === null || ! $provider->logout_at_provider) {
            return;
        }

        $request->attributes->set(
            LogoutResponse::END_SESSION_URL,
            OidcClient::for($provider)->endSessionUrl($session['id_token'], route('login')),
        );
    }
}
