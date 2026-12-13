<?php

namespace App\Models;

use App\Api\TokenAbility;
use App\Audit\Audit;
use App\Audit\Audited;
use App\Enums\UserRole;
use App\Support\UserPreferences;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Translation\HasLocalePreference;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Laravel\Sanctum\HasApiTokens;

#[Fillable(['name', 'email', 'password', 'locale', 'timezone', 'role'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements HasLocalePreference, PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use Audited;

    use HasApiTokens, HasFactory, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected static function booted(): void
    {
        // What the account did stays in the audit log; who it was does not (GDPR, art. 17).
        static::deleted(fn (User $user) => Audit::forget($user));
    }

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_confirmed_at' => 'datetime',
            'email_two_factor_at' => 'datetime',
            'last_login_at' => 'datetime',
            'role' => UserRole::class,
        ];
    }

    /**
     * Sites created by this user (FK owner on sites.user_id).
     *
     * @return HasMany<Site, $this>
     */
    public function ownedSites(): HasMany
    {
        return $this->hasMany(Site::class, 'user_id');
    }

    /**
     * Sites assigned for base-role UI access (many-to-many).
     *
     * @return BelongsToMany<Site, $this>
     */
    public function assignedSites(): BelongsToMany
    {
        return $this->belongsToMany(Site::class)->withTimestamps();
    }

    /**
     * The accounts at single sign-on providers this user signs in with.
     *
     * @return HasMany<SsoIdentity, $this>
     */
    public function ssoIdentities(): HasMany
    {
        return $this->hasMany(SsoIdentity::class);
    }

    /**
     * Whether a six-digit code sent by email is asked for after the password.
     */
    public function usesEmailCodes(): bool
    {
        return $this->email_two_factor_at !== null;
    }

    /**
     * An authenticator app or codes by email, asked for after the password, or a passkey, which
     * replaces the password and the second step together.
     */
    public function hasSecondFactor(): bool
    {
        return $this->hasEnabledTwoFactorAuthentication() || $this->usesEmailCodes() || $this->passkeys()->exists();
    }

    /**
     * Takes away every second factor — the authenticator app with its recovery codes, codes by email
     * and passkeys — for somebody who lost the phone or the mailbox. Returns how many passkeys went.
     */
    public function removeSecondFactors(): int
    {
        $this->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
            'email_two_factor_at' => null,
        ])->save();

        return $this->passkeys()->delete();
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    public function canAccessSite(Site $site): bool
    {
        $limit = TokenAbility::siteKeys($this->currentAccessToken());

        if ($limit !== null && ! in_array($site->public_key, $limit, true)) {
            return false;
        }

        if ($this->isAdmin()) {
            return true;
        }

        return $this->assignedSites()->where('sites.id', $site->id)->exists();
    }

    /**
     * Query for sites visible in the UI (admin: all; base: assigned only). Through a token
     * limited to one site, that site only.
     *
     * @return Builder<Site>
     */
    public function accessibleSitesQuery(): Builder
    {
        $query = $this->isAdmin()
            ? Site::query()
            : Site::query()->whereHas('assignedUsers', fn ($q) => $q->where('users.id', $this->id));

        $limit = TokenAbility::siteKeys($this->currentAccessToken());

        return $limit === null ? $query : $query->whereIn('sites.public_key', $limit);
    }

    /**
     * Locale for notifications and mail (including queued sends).
     */
    public function preferredLocale(): string
    {
        $locale = $this->locale;
        if (is_string($locale) && UserPreferences::isAllowedLocale($locale)) {
            return $locale;
        }

        return 'en';
    }

    /**
     * @return list<string>
     */
    public function auditExcept(): array
    {
        return ['last_login_at', 'two_factor_confirmed_at', 'email_two_factor_at'];
    }
}
