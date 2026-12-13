<?php

namespace App\Http\Controllers\Settings;

use App\Api\TokenAbility;
use App\Audit\Audit;
use App\Http\Controllers\Controller;
use App\Models\Site;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * Settings → API tokens: the personal access tokens of the REST API and of the MCP server.
 */
class ApiTokenController extends Controller
{
    /** How long a new token can last, in days; null for a token that does not expire. */
    private const array LIFETIMES = [30, 90, 365, null];

    /** What a token limited to one site may do. */
    private const array SITE_ABILITIES = [TokenAbility::StatsRead, TokenAbility::ExportsWrite];

    public function index(Request $request): Response
    {
        return Inertia::render('settings/api-tokens', [
            'tokens' => $request->user()->tokens()->latest()->get()->map(fn (PersonalAccessToken $token): array => [
                'id' => $token->id,
                'name' => $token->name,
                'abilities' => array_values(array_filter($token->abilities ?? [], fn ($ability): bool => ! str_starts_with((string) $ability, TokenAbility::SitePrefix))),
                // The site a token is limited to, when it is.
                'site' => ($keys = TokenAbility::siteKeys($token)) === null ? null : (Site::query()->whereIn('public_key', $keys)->value('name') ?? __('a deleted site')),
                'last_used_at' => $token->last_used_at?->toIso8601String(),
                'expires_at' => $token->expires_at?->toIso8601String(),
                'created_at' => $token->created_at?->toIso8601String(),
            ]),
            'abilities' => TokenAbility::grantableBy($request->user()),
            'newToken' => fn () => $request->session()->get('newToken'),
            'baseUrl' => url('/api/v1'),
            'specUrl' => route('api.v1.openapi'),
            'mcpUrl' => config('api.mcp.enabled', true) ? route('mcp') : null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'abilities' => ['required', 'array', 'min:1'],
            'abilities.*' => ['string', Rule::in(TokenAbility::grantableBy($request->user()))],
            'expires_in_days' => ['nullable', 'integer', Rule::in(array_filter(self::LIFETIMES))],
            // A token limited to one site: it reads that site only, from the REST API and from the MCP server.
            'site' => ['nullable', 'uuid'],
        ], [
            'abilities.required' => __('Choose at least one permission.'),
        ]);

        $abilities = array_values(array_unique($data['abilities']));

        if (filled($data['site'] ?? null)) {
            $site = $request->user()->accessibleSitesQuery()->where('public_key', $data['site'])->first();

            // Limited to a site, a token only reads: managing sites and users is not a matter of one site.
            if ($site === null || array_diff($abilities, self::SITE_ABILITIES) !== []) {
                throw ValidationException::withMessages([
                    'site' => $site === null ? __('Choose a site you can open.') : __('A token limited to one site can only read statistics and ask for exports.'),
                ]);
            }

            $abilities[] = TokenAbility::forSite($site);
        }

        $expiresAt = isset($data['expires_in_days']) ? now()->addDays((int) $data['expires_in_days']) : null;
        $token = $request->user()->createToken($data['name'], $abilities, $expiresAt);

        Audit::action('api-tokens.created', $request->user(), ['token' => $token->accessToken->name, 'abilities' => $abilities]);

        // Shown once, on the next page load only.
        return back()->with('newToken', $token->plainTextToken)->with('success', __('Token created.'));
    }

    public function destroy(Request $request, int $token): RedirectResponse
    {
        $record = $request->user()->tokens()->whereKey($token)->firstOrFail();
        $record->delete();

        Audit::action('api-tokens.revoked', $request->user(), ['token_id' => $token]);

        return back()->with('success', __('Token revoked.'));
    }
}
