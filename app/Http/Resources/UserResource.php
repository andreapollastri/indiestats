<?php

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin User
 */
class UserResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'role' => $this->role?->value,
            'locale' => $this->preferredLocale(),
            'timezone' => $this->timezone ?: 'UTC',
            // The second factors: an authenticator app, codes by email, passkeys.
            'two_factor_enabled' => $this->hasEnabledTwoFactorAuthentication(),
            'email_codes_enabled' => $this->usesEmailCodes(),
            'passkeys' => $this->passkeys()->count(),
            // Administrators see every site: only base users have a list.
            'sites' => $this->when(! $this->isAdmin(), fn () => $this->assignedSites()->orderBy('name')->pluck('public_key')->all()),
            'last_login_at' => $this->last_login_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
