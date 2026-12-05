<?php

namespace App\Http\Controllers\Settings;

use App\Audit\Audit;
use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\PasswordUpdateRequest;
use App\Sso\SsoSession;
use App\Support\EmailCodes;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Laravel\Fortify\Actions\DisableTwoFactorAuthentication;
use Laravel\Fortify\Features;
use Laravel\Passkeys\Passkey;

class SecurityController extends Controller
{
    /**
     * Security: the password and the second factors — an authenticator app, passkeys, codes by email.
     * Behind a fresh password confirmation.
     */
    public function edit(Request $request): Response
    {
        $user = $request->user();
        $canManageTwoFactor = Features::canManageTwoFactorAuthentication();

        return Inertia::render('settings/security', [
            'twoFactor' => [
                'available' => $canManageTwoFactor,
                'enabled' => $canManageTwoFactor && $user->hasEnabledTwoFactorAuthentication(),
                'pending' => $canManageTwoFactor && $user->two_factor_secret !== null && $user->two_factor_confirmed_at === null,
            ],
            'emailCodes' => [
                'enabled' => $user->usesEmailCodes(),
                'pending' => app(EmailCodes::class)->isPending($request->session(), 'setup'),
                'email' => $user->email,
            ],
            'passkeys' => Features::canManagePasskeys() ? $user->passkeys()->latest()->get()->map(fn (Passkey $passkey): array => [
                'id' => $passkey->id,
                'name' => $passkey->name,
                'last_used_at' => $passkey->last_used_at?->toIso8601String(),
                'created_at' => $passkey->created_at?->toIso8601String(),
            ])->all() : null,
            'provider' => SsoSession::of($request, $user)['name'] ?? null,
            'passwordRules' => Password::defaults()->toPasswordRulesString(),
        ]);
    }

    /**
     * Sends the code that proves the mailbox before codes by email are switched on.
     */
    public function sendEmailCode(Request $request, EmailCodes $codes): RedirectResponse
    {
        if (($problem = $codes->send($request->user(), $request->session(), 'setup')) !== null) {
            return back()->with('error', $problem);
        }

        return back()->with('success', __('We sent a code to :email.', ['email' => $request->user()->email]));
    }

    public function enableEmailCodes(Request $request, EmailCodes $codes): RedirectResponse
    {
        $data = $request->validate(['code' => ['required', 'string', 'max:12']]);
        $user = $request->user();

        if (! $codes->check($user, $request->session(), 'setup', $data['code'])) {
            throw ValidationException::withMessages(['code' => __('The code is not right.')]);
        }

        $user->forceFill(['email_two_factor_at' => now()])->save();
        Audit::access('auth.two-factor-enabled', $user, ['method' => 'email']);

        return back()->with('success', __('Codes by email are on: you will be asked for one after your password.'));
    }

    public function disableEmailCodes(Request $request): RedirectResponse
    {
        $request->user()->forceFill(['email_two_factor_at' => null])->save();
        Audit::access('auth.two-factor-disabled', $request->user(), ['method' => 'email']);

        return back()->with('success', __('Codes by email are off.'));
    }

    /**
     * Update the user's password.
     */
    public function update(PasswordUpdateRequest $request): RedirectResponse
    {
        $request->user()->update([
            'password' => $request->password,
        ]);

        return back()->with('success', __('Password updated.'));
    }

    /**
     * Cancel in-progress 2FA setup (QR shown but code not confirmed yet).
     */
    public function cancelTwoFactorSetup(Request $request, DisableTwoFactorAuthentication $disable): RedirectResponse
    {
        if (! Features::canManageTwoFactorAuthentication()) {
            abort(404);
        }

        $user = $request->user();

        if (! $user->two_factor_secret) {
            return redirect()->route('security.edit')->with('success', __('There is no 2FA setup to cancel.'));
        }

        if ($user->two_factor_confirmed_at !== null) {
            abort(403);
        }

        $disable($user);

        return redirect()->route('security.edit')->with(
            'success',
            __('2FA setup cancelled. You can enable it again at any time.')
        );
    }
}
