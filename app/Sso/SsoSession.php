<?php

namespace App\Sso;

use App\Models\SsoProvider;
use App\Models\User;
use Illuminate\Http\Request;

/**
 * What the session remembers about a sign-in that came through a provider. It counts only for the
 * account that signed in that way.
 */
final class SsoSession
{
    public const string KEY = 'auth.sso';

    public static function start(Request $request, SsoProvider $provider, User $user, string $idToken): void
    {
        $request->session()->put(self::KEY, [
            'user_id' => $user->getKey(),
            'provider' => $provider->slug,
            'name' => $provider->name,
            // The provider answers for the second factor unless it is set up to leave it to us.
            'trusted_second_factor' => ! $provider->requires_second_factor,
            'id_token' => $provider->logout_at_provider ? $idToken : null,
        ]);
    }

    /**
     * @return array{user_id: int, provider: string, name: string, trusted_second_factor: bool, id_token: ?string}|null
     */
    public static function of(?Request $request, ?User $user): ?array
    {
        if ($request === null || $user === null || ! $request->hasSession()) {
            return null;
        }

        $data = $request->session()->get(self::KEY);

        return is_array($data) && ($data['user_id'] ?? null) === $user->getKey() ? $data : null;
    }

    public static function trustsSecondFactor(Request $request, User $user): bool
    {
        return (bool) (self::of($request, $user)['trusted_second_factor'] ?? false);
    }
}
