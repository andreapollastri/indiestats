<?php

namespace App\Api;

use App\Models\Site;
use App\Models\User;
use Laravel\Sanctum\Contracts\HasAbilities;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * What a personal access token may do. A token never does more than its owner: a base user's token
 * reads only the sites assigned to them, and the user abilities exist for administrators alone.
 * A token can also be limited to one site, for the REST API and for the MCP server alike.
 */
final class TokenAbility
{
    public const string StatsRead = 'stats:read';

    public const string SitesWrite = 'sites:write';

    public const string ExportsWrite = 'exports:write';

    public const string UsersRead = 'users:read';

    public const string UsersWrite = 'users:write';

    /** A token limited to one site carries `site:{key}` beside its abilities. */
    public const string SitePrefix = 'site:';

    /**
     * @return list<string>
     */
    public static function all(): array
    {
        return [self::StatsRead, self::SitesWrite, self::ExportsWrite, self::UsersRead, self::UsersWrite];
    }

    /**
     * The ability that limits a token to one site.
     */
    public static function forSite(Site $site): string
    {
        return self::SitePrefix.$site->public_key;
    }

    /**
     * The keys of the sites a token is limited to, or null when it reaches every site of its owner.
     *
     * @return list<string>|null
     */
    public static function siteKeys(?HasAbilities $token): ?array
    {
        if (! $token instanceof PersonalAccessToken) {
            return null;
        }

        $keys = [];
        foreach ($token->abilities ?? [] as $ability) {
            if (is_string($ability) && str_starts_with($ability, self::SitePrefix)) {
                $keys[] = substr($ability, strlen(self::SitePrefix));
            }
        }

        return $keys === [] ? null : $keys;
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
