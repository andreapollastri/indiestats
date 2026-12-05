<?php

namespace App\Models;

use App\Audit\Audited;
use App\Enums\UserRole;
use Database\Factories\SsoProviderFactory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * An OpenID Connect provider people can sign in with.
 *
 * @property string $slug
 * @property string $name
 * @property string $preset
 * @property string $issuer
 * @property string $client_id
 * @property string|null $client_secret
 * @property string $scopes
 * @property string $email_claim
 * @property bool $enabled
 * @property bool $trust_email
 * @property bool $create_users
 * @property list<string>|null $allowed_domains
 * @property string|null $default_role
 * @property string|null $role_claim
 * @property list<array{value: string, role: string}>|null $role_map
 * @property bool $sync_roles
 * @property bool $requires_second_factor
 * @property bool $logout_at_provider
 */
class SsoProvider extends Model
{
    use Audited;

    /** @use HasFactory<SsoProviderFactory> */
    use HasFactory;

    protected $fillable = [
        'slug', 'name', 'preset', 'issuer', 'client_id', 'client_secret', 'scopes', 'email_claim', 'enabled',
        'trust_email', 'create_users', 'allowed_domains', 'default_role', 'role_claim', 'role_map', 'sync_roles',
        'requires_second_factor', 'logout_at_provider',
    ];

    protected $hidden = ['client_secret'];

    /** The secret of the provider described in the environment: it never reaches the database. */
    private ?string $environmentSecret = null;

    protected $attributes = [
        'preset' => 'custom',
        'scopes' => 'openid profile email',
        'email_claim' => 'email',
        'enabled' => true,
        'trust_email' => false,
        'create_users' => false,
        'sync_roles' => false,
        'requires_second_factor' => false,
        'logout_at_provider' => false,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'client_secret' => 'encrypted',
            'enabled' => 'boolean',
            'trust_email' => 'boolean',
            'create_users' => 'boolean',
            'allowed_domains' => 'array',
            'role_map' => 'array',
            'sync_roles' => 'boolean',
            'requires_second_factor' => 'boolean',
            'logout_at_provider' => 'boolean',
        ];
    }

    /**
     * The provider described in the environment (`config/sso.php`), if there is one. It is never saved.
     */
    public static function fromEnvironment(): ?self
    {
        /** @var array<string, mixed> $config */
        $config = config('sso.provider', []);

        if (blank($config['issuer'] ?? null) || blank($config['client_id'] ?? null)) {
            return null;
        }

        $domains = array_values(array_filter(array_map(
            fn (string $domain): string => Str::lower(trim($domain)),
            explode(',', (string) ($config['allowed_domains'] ?? '')),
        )));

        $role = UserRole::tryFrom((string) ($config['default_role'] ?? ''));

        // `SSO_OIDC_ROLE_MAP`: "provider-value=role, other-value=other-role" (admin or base).
        $roleMap = [];
        foreach (explode(',', (string) ($config['role_map'] ?? '')) as $rule) {
            [$value, $mapped] = array_map(trim(...), explode('=', $rule, 2) + [1 => '']);
            if ($value !== '' && UserRole::tryFrom($mapped) !== null) {
                $roleMap[] = ['value' => $value, 'role' => $mapped];
            }
        }

        $provider = new self;
        $provider->forceFill([
            'slug' => Str::slug((string) ($config['slug'] ?? '')) ?: 'sso',
            'name' => (string) (($config['name'] ?? null) ?: 'Single sign-on'),
            'preset' => 'custom',
            'issuer' => (string) $config['issuer'],
            'client_id' => (string) $config['client_id'],
            'scopes' => (string) (($config['scopes'] ?? null) ?: 'openid profile email'),
            'email_claim' => (string) (($config['email_claim'] ?? null) ?: 'email'),
            'enabled' => true,
            'trust_email' => (bool) ($config['trust_email'] ?? false),
            'create_users' => (bool) ($config['create_users'] ?? false),
            'allowed_domains' => $domains === [] ? null : $domains,
            'default_role' => $role?->value,
            'role_claim' => ($config['role_claim'] ?? null) ?: null,
            'role_map' => $roleMap === [] ? null : $roleMap,
            'sync_roles' => (bool) ($config['sync_roles'] ?? false),
            'requires_second_factor' => (bool) ($config['requires_second_factor'] ?? false),
            'logout_at_provider' => (bool) ($config['logout_at_provider'] ?? false),
        ]);
        $provider->environmentSecret = filled($config['client_secret'] ?? null) ? (string) $config['client_secret'] : null;

        return $provider;
    }

    public function isFromEnvironment(): bool
    {
        return ! $this->exists;
    }

    public function secret(): ?string
    {
        return $this->isFromEnvironment() ? $this->environmentSecret : $this->client_secret;
    }

    /**
     * Providers people can sign in with right now: the one of the environment first, then the saved ones.
     *
     * @return Collection<int, self>
     */
    public static function usable(): Collection
    {
        $providers = self::query()->where('enabled', true)->orderBy('name')->get();
        $environment = self::fromEnvironment();

        if ($environment !== null) {
            $providers = $providers->reject(fn (self $provider): bool => $provider->slug === $environment->slug)->prepend($environment)->values();
        }

        return $providers;
    }

    public static function findUsable(string $slug): ?self
    {
        return self::usable()->first(fn (self $provider): bool => $provider->slug === $slug);
    }

    /**
     * "Single sign-on only": passwords are kept for administrators alone. It holds only while a
     * provider is usable, so removing the last one cannot lock everybody out.
     */
    public static function isTheOnlyWayIn(): bool
    {
        return AppSetting::instance()->sso_only && self::usable()->isNotEmpty();
    }

    public function callbackUrl(): string
    {
        return route('sso.callback', ['provider' => $this->slug]);
    }

    /**
     * @return list<string>
     */
    public function scopeList(): array
    {
        $scopes = preg_split('/[\s,]+/', trim($this->scopes), flags: PREG_SPLIT_NO_EMPTY) ?: [];

        return array_values(array_unique(['openid', ...$scopes]));
    }

    public function allowsEmail(string $email): bool
    {
        $domains = $this->allowed_domains ?? [];

        if ($domains === []) {
            return true;
        }

        return in_array(Str::lower(Str::after($email, '@')), array_map(Str::lower(...), $domains), true);
    }
}
