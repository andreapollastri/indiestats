<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\PasswordUpdateRequest;
use App\Sso\SsoSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;
use Laravel\Fortify\Actions\DisableTwoFactorAuthentication;
use Laravel\Fortify\Features;

class SecurityController extends Controller
{
    /**
     * Security: password and two-factor authentication. Behind a fresh password confirmation.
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
            'provider' => SsoSession::of($request, $user)['name'] ?? null,
            'passwordRules' => Password::defaults()->toPasswordRulesString(),
        ]);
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
            return redirect()->route('security.edit')->with('success', __('Nessuna configurazione 2FA da annullare.'));
        }

        if ($user->two_factor_confirmed_at !== null) {
            abort(403);
        }

        $disable($user);

        return redirect()->route('security.edit')->with(
            'success',
            __('Configurazione 2FA annullata. Puoi riattivarla quando vuoi.')
        );
    }
}
