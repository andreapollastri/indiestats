<?php

namespace App\Providers;

use App\Actions\Fortify\RedirectToSecondFactor;
use App\Actions\Fortify\ResetUserPassword;
use App\Http\Responses\LogoutResponse;
use App\Models\SsoProvider;
use App\Models\User;
use App\Sso\SsoSession;
use App\Support\SecondFactor;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Laravel\Fortify\Actions\RedirectIfTwoFactorAuthenticatable;
use Laravel\Fortify\Contracts\LogoutResponse as LogoutResponseContract;
use Laravel\Fortify\Features;
use Laravel\Fortify\Fortify;
use Laravel\Passkeys\Passkeys;

class FortifyServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(LogoutResponseContract::class, LogoutResponse::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureActions();
        $this->configureViews();
        $this->configureRateLimiting();
    }

    /**
     * Configure Fortify actions.
     */
    private function configureActions(): void
    {
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);

        Fortify::authenticateUsing(function (Request $request): ?User {
            $email = Str::lower(trim((string) $request->input(Fortify::username())));
            $user = User::query()->whereRaw('LOWER(email) = ?', [$email])->first();

            if ($user === null || ! Hash::check((string) $request->input('password'), $user->password)) {
                return null;
            }

            // With "single sign-on only", passwords are kept for administrators alone.
            if (SsoProvider::isTheOnlyWayIn() && ! $user->isAdmin()) {
                return null;
            }

            return $user;
        });

        // The step after the password also knows about codes by email.
        $this->app->bind(RedirectIfTwoFactorAuthenticatable::class, RedirectToSecondFactor::class);

        // A passkey is a local way in, like the password: with "single sign-on only", administrators alone.
        Passkeys::authorizeLoginUsing(
            fn (Request $request, mixed $user): bool => $user instanceof User && (! SsoProvider::isTheOnlyWayIn() || $user->isAdmin()),
        );
    }

    /**
     * Configure Fortify views.
     */
    private function configureViews(): void
    {
        Fortify::loginView(function (Request $request) {
            $providers = SsoProvider::usable();
            $ssoOnly = SsoProvider::isTheOnlyWayIn();

            return Inertia::render('auth/login', [
                'status' => $request->session()->get('status'),
                'canResetPassword' => Features::enabled(Features::resetPasswords()),
                'providers' => $providers->map(fn (SsoProvider $provider): array => [
                    'slug' => $provider->slug,
                    'name' => $provider->name,
                    'preset' => $provider->preset,
                ])->values(),
                'ssoOnly' => $ssoOnly,
                // The way in for administrators when the provider is unavailable.
                'passwordSignIn' => ! $ssoOnly || $request->boolean('local'),
            ]);
        });

        Fortify::resetPasswordView(fn (Request $request) => Inertia::render('auth/reset-password', [
            'email' => (string) $request->email,
            'token' => (string) $request->route('token'),
            'passwordRules' => Password::defaults()->toPasswordRulesString(),
        ]));

        Fortify::requestPasswordResetLinkView(fn (Request $request) => Inertia::render('auth/forgot-password', [
            'status' => $request->session()->get('status'),
        ]));

        // Whoever also switched on codes by email can ask for one when the app is not at hand.
        Fortify::twoFactorChallengeView(function (Request $request) {
            $methods = ($user = User::query()->find($request->session()->get('login.id'))) === null ? [] : SecondFactor::methods($user);

            return Inertia::render('auth/two-factor-challenge', [
                'authenticatorApp' => in_array(SecondFactor::APP, $methods, true),
                'passkeys' => in_array(SecondFactor::PASSKEY, $methods, true),
                'emailCodes' => in_array(SecondFactor::EMAIL, $methods, true),
            ]);
        });

        Fortify::confirmPasswordView(fn (Request $request) => Inertia::render('auth/confirm-password', [
            'provider' => ($session = SsoSession::of($request, $request->user())) === null ? null : [
                'slug' => $session['provider'],
                'name' => $session['name'],
            ],
            'passkeys' => Features::canManagePasskeys() && $request->user()?->hasPasskeysEnabled() === true,
        ]));
    }

    /**
     * Configure rate limiting.
     */
    private function configureRateLimiting(): void
    {
        RateLimiter::for('two-factor', function (Request $request) {
            return Limit::perMinute(5)->by($request->session()->get('login.id'));
        });

        RateLimiter::for('passkeys', fn (Request $request) => Limit::perMinute(10)->by(
            ($request->input('credential.id') ?: $request->session()->getId()).'|'.$request->ip(),
        ));

        RateLimiter::for('login', function (Request $request) {
            $throttleKey = Str::transliterate(Str::lower($request->input(Fortify::username())).'|'.$request->ip());

            return Limit::perMinute(5)->by($throttleKey);
        });

        RateLimiter::for('password-reset-email', function (Request $request) {
            $minutes = max(1, (int) config('auth_email.resend_minutes', 15));
            $email = Str::transliterate(Str::lower((string) $request->input(Fortify::email(), '')));

            return Limit::perMinutes($minutes, 1)->by('password-reset-email:'.$email.'|'.$request->ip());
        });

        // The REST API: per token, so two scripts of the same person do not share the budget.
        RateLimiter::for('api', function (Request $request) {
            $token = $request->user()?->currentAccessToken();
            $key = $token !== null && method_exists($token, 'getKey') ? 'token:'.$token->getKey() : 'ip:'.$request->ip();

            return Limit::perMinute(max(1, (int) config('api.rate_limit', 120)))->by($key);
        });
    }
}
