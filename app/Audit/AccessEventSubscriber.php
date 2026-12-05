<?php

namespace App\Audit;

use App\Models\User;
use App\Sso\SsoSession;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Events\Dispatcher;
use Laravel\Fortify\Events\RecoveryCodesGenerated;
use Laravel\Fortify\Events\TwoFactorAuthenticationConfirmed;
use Laravel\Fortify\Events\TwoFactorAuthenticationDisabled;
use Laravel\Fortify\Events\TwoFactorAuthenticationFailed;
use Laravel\Passkeys\Events\PasskeyDeleted;
use Laravel\Passkeys\Events\PasskeyRegistered;
use Laravel\Passkeys\Events\PasskeyVerified;

/**
 * Records who got in, who tried, and every change to the ways of getting in.
 */
class AccessEventSubscriber
{
    public function onLogin(Login $event): void
    {
        if ($event->guard !== 'web' || ! $event->user instanceof User) {
            return;
        }

        $provider = SsoSession::of(request(), $event->user)['provider'] ?? null;

        if ($provider !== null) {
            Audit::access('auth.sso-login', $event->user, ['provider' => $provider]);

            return;
        }

        Audit::access('auth.login', $event->user, ['remember' => $event->remember]);
    }

    public function onFailed(Failed $event): void
    {
        if ($event->guard !== 'web') {
            return;
        }

        Audit::access('auth.failed', $event->user instanceof User ? $event->user : null, [
            'email' => mb_substr((string) ($event->credentials['email'] ?? ''), 0, 255),
        ]);
    }

    public function onLockout(Lockout $event): void
    {
        Audit::access('auth.lockout', null, ['email' => mb_substr((string) $event->request->input('email', ''), 0, 255)]);
    }

    public function onLogout(Logout $event): void
    {
        if ($event->guard === 'web' && $event->user instanceof User) {
            Audit::access('auth.logout', $event->user);
        }
    }

    public function onPasswordReset(PasswordReset $event): void
    {
        if ($event->user instanceof User) {
            Audit::access('auth.password-reset', $event->user);
        }
    }

    public function onTwoFactorConfirmed(TwoFactorAuthenticationConfirmed $event): void
    {
        Audit::access('auth.two-factor-enabled', $event->user, ['method' => 'app']);
    }

    public function onTwoFactorDisabled(TwoFactorAuthenticationDisabled $event): void
    {
        Audit::access('auth.two-factor-disabled', $event->user, ['method' => 'app']);
    }

    public function onTwoFactorFailed(TwoFactorAuthenticationFailed $event): void
    {
        Audit::access('auth.two-factor-failed', $event->user, ['method' => 'app']);
    }

    public function onRecoveryCodesGenerated(RecoveryCodesGenerated $event): void
    {
        Audit::access('auth.recovery-codes-generated', $event->user);
    }

    public function onPasskeyRegistered(PasskeyRegistered $event): void
    {
        if ($event->user instanceof User) {
            Audit::access('auth.passkey-added', $event->user, ['passkey' => $event->passkey->name]);
        }
    }

    public function onPasskeyDeleted(PasskeyDeleted $event): void
    {
        if ($event->user instanceof User) {
            Audit::access('auth.passkey-removed', $event->user, ['passkey' => $event->passkey->name]);
        }
    }

    public function onPasskeyVerified(PasskeyVerified $event): void
    {
        if ($event->user instanceof User) {
            Audit::access('auth.passkey-used', $event->user, ['passkey' => $event->passkey->name]);
        }
    }

    /**
     * @return array<class-string, string>
     */
    public function subscribe(Dispatcher $events): array
    {
        $listeners = [
            Login::class => 'onLogin',
            Failed::class => 'onFailed',
            Lockout::class => 'onLockout',
            Logout::class => 'onLogout',
            PasswordReset::class => 'onPasswordReset',
            TwoFactorAuthenticationConfirmed::class => 'onTwoFactorConfirmed',
            TwoFactorAuthenticationDisabled::class => 'onTwoFactorDisabled',
            TwoFactorAuthenticationFailed::class => 'onTwoFactorFailed',
            RecoveryCodesGenerated::class => 'onRecoveryCodesGenerated',
            PasskeyRegistered::class => 'onPasskeyRegistered',
            PasskeyDeleted::class => 'onPasskeyDeleted',
            PasskeyVerified::class => 'onPasskeyVerified',
        ];

        // Applications without Fortify (or without passkeys) simply do not have those events.
        return array_filter($listeners, class_exists(...), ARRAY_FILTER_USE_KEY);
    }
}
