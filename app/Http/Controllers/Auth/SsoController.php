<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\SsoProvider;
use App\Models\User;
use App\Sso\OidcClient;
use App\Sso\SsoException;
use App\Sso\SsoProvisioner;
use App\Sso\SsoSession;
use App\Support\EmailCodes;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Sign-in through an OpenID Connect provider: Authorization Code flow with PKCE.
 */
class SsoController extends Controller
{
    /** Minutes a person has to come back from the provider. */
    private const int ATTEMPT_MINUTES = 10;

    public function redirect(Request $request, string $provider): RedirectResponse
    {
        $provider = SsoProvider::findUsable($provider) ?? abort(404);

        $attempt = [
            'state' => Str::random(48),
            'nonce' => Str::random(48),
            'verifier' => Str::random(96),
            'started_at' => now()->getTimestamp(),
        ];

        try {
            $url = OidcClient::for($provider)->authorizationUrl($provider->callbackUrl(), $attempt['state'], $attempt['nonce'], $attempt['verifier']);
        } catch (SsoException $exception) {
            return $this->fail($request, $provider, $exception);
        }

        $request->session()->put($this->attemptKey($provider), $attempt);

        return redirect()->away($url);
    }

    public function callback(Request $request, string $provider, SsoProvisioner $provisioner): RedirectResponse
    {
        $provider = SsoProvider::findUsable($provider) ?? abort(404);

        try {
            /** @var array{state: string, nonce: string, verifier: string, started_at: int}|null $attempt */
            $attempt = $request->session()->pull($this->attemptKey($provider));

            if (! is_array($attempt)
                || ! is_string($request->query('state'))
                || ! hash_equals($attempt['state'], $request->query('state'))
                || now()->getTimestamp() - $attempt['started_at'] > self::ATTEMPT_MINUTES * 60) {
                throw SsoException::because('state', __('The sign-in expired or was started in another browser. Try again.'));
            }

            if ($request->filled('error')) {
                throw SsoException::because(
                    'provider-error:'.Str::limit((string) $request->query('error'), 60, ''),
                    __('The provider did not complete the sign-in. Try again.'),
                );
            }

            if (! is_string($request->query('code')) || $request->query('code') === '') {
                throw SsoException::because('no-code', __('The provider did not complete the sign-in. Try again.'));
            }

            $client = OidcClient::for($provider);
            $tokens = $client->exchange($request->query('code'), $provider->callbackUrl(), $attempt['verifier']);
            $claims = $client->verifyIdToken($tokens['id_token'], $attempt['nonce']);

            if (! isset($claims[$provider->email_claim ?: 'email']) && $tokens['access_token'] !== null) {
                // The verified ID token wins over anything UserInfo says.
                $claims += $client->userInfo($tokens['access_token'], (string) $claims['sub']);
            }

            $user = $provisioner->resolve($provider, $claims);
        } catch (SsoException $exception) {
            return $this->fail($request, $provider, $exception);
        }

        return $this->signIn($request, $provider, $user, $tokens['id_token']);
    }

    private function signIn(Request $request, SsoProvider $provider, User $user, string $idToken): RedirectResponse
    {
        $current = $request->user();

        // Someone already signed in comes back from the provider to prove it is still them.
        if ($current !== null && $current->isNot($user)) {
            return $this->fail($request, $provider, SsoException::because('other-account', __('The provider signed in a different account than the one in use here.')));
        }

        $session = $request->session();
        SsoSession::start($request, $provider, $user, $idToken);

        if ($current === null && $provider->requires_second_factor && $user->hasEnabledTwoFactorAuthentication()) {
            // Hand over to Fortify's challenge, exactly where a password sign-in would be.
            $session->put(['login.id' => $user->getKey(), 'login.remember' => false]);

            return redirect()->route('two-factor.login');
        }

        if ($current === null && $provider->requires_second_factor && $user->usesEmailCodes()) {
            // Or to the code by email, for whoever uses that instead.
            if (($problem = app(EmailCodes::class)->send($user, $session, 'login')) !== null) {
                return $this->fail($request, $provider, SsoException::because('email-code', $problem));
            }
            $session->put(['login.id' => $user->getKey(), 'login.remember' => false]);

            return redirect()->route('email-code.show');
        }

        if ($current === null) {
            Auth::guard('web')->login($user);
            $session->regenerate();
        }

        // Coming back from the provider is a fresh proof of identity, like typing the password.
        $session->put('auth.password_confirmed_at', now()->getTimestamp());

        Log::info('sso.login', ['provider' => $provider->slug, 'user' => $user->id]);

        return redirect()->intended(route('dashboard'));
    }

    private function fail(Request $request, SsoProvider $provider, SsoException $exception): RedirectResponse
    {
        Log::warning('sso.failed', ['provider' => $provider->slug, 'reason' => $exception->reason]);

        $target = $request->user() === null ? route('login') : url()->previous(route('dashboard'));

        return redirect()->to($target)->withErrors(['sso' => $exception->getMessage()]);
    }

    private function attemptKey(SsoProvider $provider): string
    {
        return "sso.attempts.{$provider->slug}";
    }
}
