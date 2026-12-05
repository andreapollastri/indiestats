<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Events\TwoFactorAuthenticationChallenged;
use Symfony\Component\HttpFoundation\Response;

/**
 * The second step of a sign-in, the same after a password and after a provider that leaves it to
 * this application: an authenticator app, a passkey or security key, or a code by email — whichever
 * the account has set up. A passkey used to sign in without a password is already two factors.
 */
final class SecondFactor
{
    public const string APP = 'app';

    public const string PASSKEY = 'passkey';

    public const string EMAIL = 'email';

    /**
     * The ways this account can prove itself after the password, strongest first.
     *
     * @return list<string>
     */
    public static function methods(User $user): array
    {
        return array_values(array_filter([
            $user->hasEnabledTwoFactorAuthentication() ? self::APP : null,
            $user->passkeys()->exists() ? self::PASSKEY : null,
            $user->usesEmailCodes() ? self::EMAIL : null,
        ]));
    }

    /**
     * Puts the person on the second step, or returns null when the account has no second factor.
     */
    public static function handOver(Request $request, User $user, bool $remember): ?Response
    {
        $methods = self::methods($user);

        if ($methods === []) {
            return null;
        }

        $request->session()->put(['login.id' => $user->getKey(), 'login.remember' => $remember]);

        if (in_array(self::APP, $methods, true) || in_array(self::PASSKEY, $methods, true)) {
            if (in_array(self::APP, $methods, true)) {
                TwoFactorAuthenticationChallenged::dispatch($user);
            }

            return $request->wantsJson()
                ? response()->json(['two_factor' => true])
                : redirect()->route('two-factor.login');
        }

        // Codes by email only: one is sent at once, as the person expects it.
        if (($problem = app(EmailCodes::class)->send($user, $request->session(), 'login')) !== null) {
            $request->session()->forget(['login.id', 'login.remember']);

            throw ValidationException::withMessages(['email' => $problem]);
        }

        return $request->wantsJson()
            ? response()->json(['two_factor' => true, 'email_code' => true])
            : redirect()->route('email-code.show');
    }
}
