<?php

namespace App\Http\Controllers\Settings;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\AppSetting;
use App\Models\SsoIdentity;
use App\Models\SsoProvider;
use App\Sso\OidcClient;
use App\Sso\SsoException;
use App\Sso\SsoPresets;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Settings → Single sign-on: the OpenID Connect providers people can sign in with. Administrators only.
 */
class SsoProviderController extends Controller
{
    public function index(): Response
    {
        $environment = SsoProvider::fromEnvironment();
        $people = SsoIdentity::query()->toBase()->selectRaw('provider, COUNT(DISTINCT user_id) AS people')->groupBy('provider')->pluck('people', 'provider');

        $providers = SsoProvider::query()->orderBy('name')->get()
            ->when($environment !== null, fn ($providers) => $providers->prepend($environment))
            ->map(fn (SsoProvider $provider): array => [
                'id' => $provider->exists ? $provider->id : null,
                'slug' => $provider->slug,
                'name' => $provider->name,
                'preset' => $provider->preset,
                'issuer' => $provider->issuer,
                'client_id' => $provider->client_id,
                'has_secret' => filled($provider->secret()),
                'scopes' => $provider->scopes,
                'email_claim' => $provider->email_claim,
                'enabled' => $provider->enabled,
                'trust_email' => $provider->trust_email,
                'create_users' => $provider->create_users,
                'allowed_domains' => implode(', ', $provider->allowed_domains ?? []),
                'default_role' => $provider->default_role,
                'role_claim' => $provider->role_claim,
                'role_map' => array_values($provider->role_map ?? []),
                'sync_roles' => $provider->sync_roles,
                'requires_second_factor' => $provider->requires_second_factor,
                'logout_at_provider' => $provider->logout_at_provider,
                'callback_url' => $provider->callbackUrl(),
                'from_environment' => $provider->isFromEnvironment(),
                'people' => (int) ($people[$provider->slug] ?? 0),
            ])->values();

        return Inertia::render('settings/sso', [
            'providers' => $providers,
            'presets' => SsoPresets::all(),
            'roles' => array_map(fn (UserRole $role): string => $role->value, UserRole::cases()),
            'ssoOnly' => (bool) AppSetting::instance()->sso_only,
            'callbackPattern' => str_replace('provider-name', '{name}', route('sso.callback', ['provider' => 'provider-name'])),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        $provider = new SsoProvider($data);
        $provider->slug = $this->uniqueSlug($data['name']);
        $provider->save();

        Log::info('sso.provider-added', ['provider' => $provider->slug, 'by' => $request->user()->id]);

        return back()->with('success', __('Provider added. Register its callback address at the provider, then try it.'));
    }

    public function update(Request $request, SsoProvider $provider): RedirectResponse
    {
        $data = $this->validated($request);

        // An empty secret field means "keep the one already saved".
        if (blank($data['client_secret'] ?? null) && ! $request->boolean('clear_secret')) {
            unset($data['client_secret']);
        }

        $addressChanged = $provider->issuer !== $data['issuer'];
        $previous = OidcClient::for($provider);

        $provider->fill($data)->save();

        if ($addressChanged) {
            $previous->forget();
        }

        $this->leaveOnlyModeWithoutProviders();

        return back()->with('success', __('Provider saved.'));
    }

    public function destroy(Request $request, SsoProvider $provider): RedirectResponse
    {
        OidcClient::for($provider)->forget();
        SsoIdentity::query()->where('provider', $provider->slug)->delete();
        $provider->delete();

        Log::info('sso.provider-removed', ['provider' => $provider->slug, 'by' => $request->user()->id]);

        $this->leaveOnlyModeWithoutProviders();

        return back()->with('success', __('Provider removed. People who signed in with it keep their accounts.'));
    }

    /**
     * Reads the provider's configuration and signing keys, without signing anybody in.
     */
    public function test(string $slug): RedirectResponse
    {
        $provider = $this->find($slug);
        $client = OidcClient::for($provider);

        try {
            $client->forget();
            $discovery = $client->discovery(fresh: true);
        } catch (SsoException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', __('The provider answers: sign-in at :host.', ['host' => parse_url($discovery->authorizationEndpoint, PHP_URL_HOST)]));
    }

    /**
     * "Single sign-on only": passwords stay for administrators alone.
     */
    public function only(Request $request): RedirectResponse
    {
        $enabled = (bool) $request->validate(['enabled' => ['required', 'boolean']])['enabled'];

        if ($enabled && SsoProvider::usable()->isEmpty()) {
            return back()->with('error', __('Add and enable a provider first.'));
        }

        $settings = AppSetting::instance();
        $settings->sso_only = $enabled;
        $settings->save();

        return back()->with('success', __('Settings saved.'));
    }

    /**
     * "Single sign-on only" makes no sense once the last provider is gone or switched off.
     */
    private function leaveOnlyModeWithoutProviders(): void
    {
        $settings = AppSetting::instance();

        if ($settings->sso_only && SsoProvider::usable()->isEmpty()) {
            $settings->sso_only = false;
            $settings->save();
        }
    }

    private function find(string $slug): SsoProvider
    {
        $environment = SsoProvider::fromEnvironment();

        return $environment?->slug === $slug ? $environment : SsoProvider::query()->where('slug', $slug)->firstOrFail();
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        $roles = array_map(fn (UserRole $role): string => $role->value, UserRole::cases());

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'preset' => ['required', Rule::in(SsoPresets::ids())],
            'issuer' => ['required', 'string', 'max:255', 'url:http,https', 'not_regex:/[{}]/'],
            'client_id' => ['required', 'string', 'max:255'],
            'client_secret' => ['nullable', 'string', 'max:2000'],
            'scopes' => ['required', 'string', 'max:255', 'regex:/^[\w:.\/\- ]+$/'],
            'email_claim' => ['required', 'string', 'max:64', 'regex:/^[\w:.\/\-]+$/'],
            'enabled' => ['boolean'],
            'trust_email' => ['boolean'],
            'create_users' => ['boolean'],
            'allowed_domains' => ['nullable', 'string', 'max:1000'],
            'default_role' => ['nullable', 'string', Rule::in($roles)],
            'role_claim' => ['nullable', 'string', 'max:120', 'regex:/^[\w:.\/\-]+$/'],
            'role_map' => ['nullable', 'array', 'max:50'],
            'role_map.*.value' => ['required', 'string', 'max:255'],
            'role_map.*.role' => ['required', 'string', Rule::in($roles)],
            'sync_roles' => ['boolean'],
            'requires_second_factor' => ['boolean'],
            'logout_at_provider' => ['boolean'],
        ], [
            'issuer.not_regex' => __('Replace the parts in curly brackets with the values of your provider.'),
        ]);

        $domains = array_values(array_unique(array_filter(array_map(
            fn (string $domain): string => Str::lower(ltrim(trim($domain), '@')),
            preg_split('/[\s,;]+/', (string) ($data['allowed_domains'] ?? '')) ?: [],
        ))));

        foreach ($domains as $domain) {
            if (! preg_match('/^(?=.{1,253}$)([a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}$/', $domain)) {
                throw ValidationException::withMessages(['allowed_domains' => __(':domain is not a domain name.', ['domain' => $domain])]);
            }
        }

        $data['allowed_domains'] = $domains === [] ? null : $domains;
        $data['role_map'] = blank($data['role_map'] ?? null) ? null : array_values($data['role_map']);
        $data['issuer'] = trim($data['issuer']);

        foreach (['enabled', 'trust_email', 'create_users', 'sync_roles', 'requires_second_factor', 'logout_at_provider'] as $flag) {
            $data[$flag] = (bool) ($data[$flag] ?? false);
        }

        return $data;
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::limit(Str::slug($name) ?: 'provider', 48, '');
        $taken = array_merge(SsoProvider::query()->pluck('slug')->all(), array_filter([SsoProvider::fromEnvironment()?->slug]));

        $slug = $base;
        for ($suffix = 2; in_array($slug, $taken, true); $suffix++) {
            $slug = "{$base}-{$suffix}";
        }

        return $slug;
    }
}
