<?php

namespace App\Actions\Fortify;

use App\Models\User;
use App\Support\SecondFactor;
use Laravel\Fortify\Actions\RedirectIfTwoFactorAuthenticatable;

/**
 * After the password, the second step for every account that has one: an authenticator app, a
 * passkey or security key, or codes by email. Bound in place of Fortify's own step, which knows
 * only the authenticator app.
 */
class RedirectToSecondFactor extends RedirectIfTwoFactorAuthenticatable
{
    public function handle($request, $next)
    {
        $user = $this->validateCredentials($request);

        if ($user instanceof User && ($response = SecondFactor::handOver($request, $user, $request->boolean('remember'))) !== null) {
            return $response;
        }

        return $next($request);
    }
}
