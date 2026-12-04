<?php

namespace App\Http\Controllers\Settings;

use App\Api\TokenAbility;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * Settings → API tokens: the personal access tokens of the REST API.
 */
class ApiTokenController extends Controller
{
    /** How long a new token can last, in days; null for a token that does not expire. */
    private const array LIFETIMES = [30, 90, 365, null];

    public function index(Request $request): Response
    {
        return Inertia::render('settings/api-tokens', [
            'tokens' => $request->user()->tokens()->latest()->get()->map(fn (PersonalAccessToken $token): array => [
                'id' => $token->id,
                'name' => $token->name,
                'abilities' => $token->abilities,
                'last_used_at' => $token->last_used_at?->toIso8601String(),
                'expires_at' => $token->expires_at?->toIso8601String(),
                'created_at' => $token->created_at?->toIso8601String(),
            ]),
            'abilities' => TokenAbility::grantableBy($request->user()),
            'newToken' => fn () => $request->session()->get('newToken'),
            'baseUrl' => url('/api/v1'),
            'specUrl' => route('api.v1.openapi'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'abilities' => ['required', 'array', 'min:1'],
            'abilities.*' => ['string', Rule::in(TokenAbility::grantableBy($request->user()))],
            'expires_in_days' => ['nullable', 'integer', Rule::in(array_filter(self::LIFETIMES))],
        ], [
            'abilities.required' => __('Choose at least one permission.'),
        ]);

        $expiresAt = isset($data['expires_in_days']) ? now()->addDays((int) $data['expires_in_days']) : null;
        $token = $request->user()->createToken($data['name'], array_values(array_unique($data['abilities'])), $expiresAt);

        Log::info('api.token-created', ['user' => $request->user()->id, 'token' => $token->accessToken->id, 'abilities' => $data['abilities']]);

        // Shown once, on the next page load only.
        return back()->with('newToken', $token->plainTextToken)->with('success', __('Token created.'));
    }

    public function destroy(Request $request, int $token): RedirectResponse
    {
        $record = $request->user()->tokens()->whereKey($token)->firstOrFail();
        $record->delete();

        Log::info('api.token-revoked', ['user' => $request->user()->id, 'token' => $token]);

        return back()->with('success', __('Token revoked.'));
    }
}
