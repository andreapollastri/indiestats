<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Ties an account to the person a provider knows: the provider's `sub`, never the email, is the key.
 *
 * @property int $user_id
 * @property string $provider
 * @property string $subject
 * @property string|null $email
 */
class SsoIdentity extends Model
{
    protected $fillable = ['user_id', 'provider', 'subject', 'email', 'last_login_at'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'last_login_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
