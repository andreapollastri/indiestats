<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\SsoIdentity;
use App\Models\SsoProvider;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use Inertia\Response;

class AccountController extends Controller
{
    /**
     * Profile: name and email, and the providers the account signs in with.
     */
    public function edit(Request $request): Response
    {
        return Inertia::render('settings/account', [
            'identities' => $this->identities($request->user()),
            'status' => $request->session()->get('status'),
        ]);
    }

    /**
     * Unties the account from a provider: the next sign-in through it is matched by email again.
     */
    public function destroyIdentity(Request $request, SsoIdentity $identity): RedirectResponse
    {
        abort_unless($identity->user_id === $request->user()->id, 404);

        $identity->delete();

        Log::info('sso.unlinked', ['provider' => $identity->provider, 'user' => $request->user()->id]);

        return back()->with('success', __('Sign-in removed.'));
    }

    /**
     * @return list<array{id: int, provider: string, email: ?string, last_login_at: ?string}>
     */
    private function identities(User $user): array
    {
        $names = SsoProvider::query()->pluck('name', 'slug');
        $environment = SsoProvider::fromEnvironment();

        return SsoIdentity::query()->where('user_id', $user->id)->orderBy('provider')->get()
            ->map(fn (SsoIdentity $identity): array => [
                'id' => $identity->id,
                'provider' => $environment?->slug === $identity->provider ? $environment->name : ($names[$identity->provider] ?? $identity->provider),
                'email' => $identity->email,
                'last_login_at' => $identity->last_login_at?->toIso8601String(),
            ])
            ->values()
            ->all();
    }
}
