<?php

namespace App\Http\Middleware;

use App\Models\SsoProvider;
use App\Sso\SsoSession;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * With "single sign-on only", a session opened with a password is accepted only from administrators:
 * they are the way back in when the provider is down. Everybody else signs in through a provider.
 */
class EnsureUserMaySignIn
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null || $user->isAdmin() || SsoSession::of($request, $user) !== null || ! SsoProvider::isTheOnlyWayIn()) {
            return $next($request);
        }

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->withErrors(['sso' => __('Sign in with single sign-on.')]);
    }
}
