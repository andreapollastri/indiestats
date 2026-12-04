<?php

namespace App\Actions\Fortify;

use App\Models\User;
use App\Support\EmailCodes;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Actions\RedirectIfTwoFactorAuthenticatable;
use Laravel\Fortify\Fortify;

/**
 * The step after the password. An authenticator app is asked for its code, as Fortify does; without
 * one, whoever switched on codes by email is sent a code and asked for it. Bound in place of
 * Fortify's own step.
 */
class RedirectToSecondFactor extends RedirectIfTwoFactorAuthenticatable
{
    /**
     * @param  Request  $request
     * @param  callable  $next
     * @return mixed
     */
    public function handle($request, $next)
    {
        $user = $this->validateCredentials($request);

        if ($user instanceof User && $user->hasEnabledTwoFactorAuthentication()) {
            return $this->twoFactorChallengeResponse($request, $user);
        }

        if ($user instanceof User && $user->usesEmailCodes()) {
            if (($problem = app(EmailCodes::class)->send($user, $request->session(), 'login')) !== null) {
                throw ValidationException::withMessages([Fortify::username() => $problem]);
            }

            $request->session()->put(['login.id' => $user->getKey(), 'login.remember' => $request->boolean('remember')]);

            return $request->wantsJson()
                ? response()->json(['two_factor' => true, 'email_code' => true])
                : redirect()->route('email-code.show');
        }

        return $next($request);
    }
}
