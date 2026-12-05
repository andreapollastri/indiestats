<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * One entry of the audit log. Written by `App\Audit\Audit`, never edited: the only changes are the
 * nightly pruning of old entries and the pseudonymisation of a deleted account.
 *
 * @property int $id
 * @property string $log
 * @property string $event
 * @property string|null $actor_id
 * @property string|null $actor_label
 * @property string|null $subject_type
 * @property string|null $subject_id
 * @property string|null $subject_label
 * @property array<string, mixed>|null $properties
 * @property string|null $ip_address
 * @property string|null $user_agent
 * @property Carbon|null $created_at
 */
class AuditLog extends Model
{
    use MassPrunable;

    public const string ACCESS = 'access';

    public const string ACTIONS = 'actions';

    public const UPDATED_AT = null;

    protected $guarded = ['id'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'properties' => 'array',
            'created_at' => 'datetime',
        ];
    }

    /**
     * Entries older than the retention period (`AUDIT_RETENTION_DAYS`), deleted by `model:prune`.
     *
     * @return Builder<self>
     */
    public function prunable(): Builder
    {
        return static::query()->where('created_at', '<', now()->subDays((int) config('audit.retention_days', 365)));
    }

    /**
     * The entries about a person: what they did and what was done to their account.
     *
     * @param  Builder<self>  $query
     */
    public function scopeAbout(Builder $query, Model $person): void
    {
        $id = (string) $person->getKey();

        $query->where(fn (Builder $inner) => $inner
            ->where('actor_id', $id)
            ->orWhere(fn (Builder $subject) => $subject->where('subject_type', $person::class)->where('subject_id', $id)));
    }
}
