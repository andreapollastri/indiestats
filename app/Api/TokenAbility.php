<?php

namespace App\Api;

use App\Models\User;

/**
 * What a personal access token may do. A token never does more than its owner: a base user's token
 * reads only the sites assigned to them, and the user abilities exist for administrators alone.
 */
final class TokenAbility
{
    public const string StatsRead = 'stats:read';

    public const string SitesWrite = 'sites:write';

    public const string ExportsWrite = 'exports:write';

    public const string UsersRead = 'users:read';

    public const string UsersWrite = 'users:write';

    /**
     * @return list<string>
     */
    public static function all(): array
    {
        return [self::StatsRead, self::SitesWrite, self::ExportsWrite, self::UsersRead, self::UsersWrite];
    }

    /**
     * The abilities the user may give a token of theirs.
     *
     * @return list<string>
     */
    public static function grantableBy(User $user): array
    {
        return $user->isAdmin()
            ? self::all()
            : [self::StatsRead, self::SitesWrite, self::ExportsWrite];
    }
}
