<?php

namespace App\Api;

use App\Support\AnalyticsFilters;
use App\Support\UserAnalyticsRange;

/**
 * The OpenAPI 3.1 description of the REST API, served at /api/v1/openapi.json. Written by hand next to
 * the routes (routes/api.php) so it says exactly what they do; ApiDocumentationTest checks that every
 * route is described.
 */
final class OpenApi
{
    /**
     * @return array<string, mixed>
     */
    public static function document(string $serverUrl, string $version): array
    {
        $site = ['name' => 'site', 'in' => 'path', 'required' => true, 'description' => 'The key of the site (a UUID, as in its tracking snippet).', 'schema' => ['type' => 'string', 'format' => 'uuid']];

        return [
            'openapi' => '3.1.0',
            'info' => [
                'title' => 'IndieStats API',
                'version' => $version,
                'summary' => 'Sites, statistics, goals, exports and users of an IndieStats installation.',
                'description' => "Every request carries a personal access token (Settings → API tokens) as `Authorization: Bearer <token>`.\n\n"
                    .'A token has abilities (`stats:read`, `sites:write`, `exports:write`, `users:read`, `users:write`) and never does more than its owner: '
                    ."a base user's token sees only the sites assigned to them, and only administrators manage sites and users.\n\n"
                    .'Statistics take a period — `range` ('.implode(', ', UserAnalyticsRange::RANGES).') or `from` and `to` — and filters, `filter[source]=google&filter[country]=IT`. '
                    ."Days follow the timezone of the token's owner. Each token may make ".config('api.rate_limit').' requests a minute.',
                'license' => ['name' => 'MIT', 'identifier' => 'MIT'],
            ],
            'servers' => [['url' => $serverUrl]],
            'security' => [['token' => []]],
            'tags' => [
                ['name' => 'Account', 'description' => 'The owner of the token.'],
                ['name' => 'Sites', 'description' => 'The sites IndieStats measures.'],
                ['name' => 'Statistics', 'description' => 'What the site page shows: summary, trend, breakdowns, events, countries, real time.'],
                ['name' => 'Goals', 'description' => 'Custom events followed as goals.'],
                ['name' => 'Exports', 'description' => 'Excel workbooks built on the queue.'],
                ['name' => 'Users', 'description' => 'People who sign in (administrators only).'],
            ],
            'paths' => [
                '/me' => [
                    'get' => self::operation('Account', 'getMe', 'The owner of the token and its abilities', null, [], self::ok(['$ref' => '#/components/schemas/Me'])),
                ],
                '/sites' => [
                    'get' => self::operation('Sites', 'listSites', 'List the sites the owner may see', TokenAbility::StatsRead, [
                        self::query('search', 'Part of the name.'),
                        self::perPage(),
                        self::query('page', 'The page.', 'integer'),
                    ], self::ok(self::paginated('#/components/schemas/Site'))),
                    'post' => self::operation('Sites', 'createSite', 'Add a site (administrators)', TokenAbility::SitesWrite, [], self::created('#/components/schemas/Site'), ['$ref' => '#/components/schemas/SiteInput']),
                ],
                '/sites/{site}' => [
                    'parameters' => [$site],
                    'get' => self::operation('Sites', 'getSite', 'A site, with its tracking snippet', TokenAbility::StatsRead, [], self::ok(['type' => 'object', 'properties' => ['data' => ['$ref' => '#/components/schemas/Site']]])),
                    'patch' => self::operation('Sites', 'updateSite', 'Change a site (administrators). PUT replaces both fields', TokenAbility::SitesWrite, [], self::ok(['type' => 'object', 'properties' => ['data' => ['$ref' => '#/components/schemas/Site']]]), ['$ref' => '#/components/schemas/SiteInput']),
                    'put' => self::operation('Sites', 'replaceSite', 'Replace the name and the domains of a site (administrators)', TokenAbility::SitesWrite, [], self::ok(['type' => 'object', 'properties' => ['data' => ['$ref' => '#/components/schemas/Site']]]), ['$ref' => '#/components/schemas/SiteInput']),
                    'delete' => self::operation('Sites', 'deleteSite', 'Delete a site and all its data (administrators)', TokenAbility::SitesWrite, [], ['204' => ['description' => 'Deleted.']]),
                ],
                '/sites/{site}/summary' => [
                    'parameters' => [$site],
                    'get' => self::operation('Statistics', 'getSummary', 'Headline figures, the period before, and the trend', TokenAbility::StatsRead, [
                        ...self::period(),
                        self::query('compare', 'Also the figures of the period of the same length just before (default true).', 'boolean'),
                    ], self::ok(['$ref' => '#/components/schemas/Summary'])),
                ],
                '/sites/{site}/timeseries' => [
                    'parameters' => [$site],
                    'get' => self::operation('Statistics', 'getTimeseries', 'Pageviews and visitors per hour (one day) or per day', TokenAbility::StatsRead, self::period(), self::ok([
                        'type' => 'object',
                        'properties' => ['data' => ['type' => 'array', 'items' => ['$ref' => '#/components/schemas/Point']], 'meta' => ['$ref' => '#/components/schemas/PeriodMeta']],
                    ])),
                ],
                '/sites/{site}/breakdowns/{dimension}' => [
                    'parameters' => [$site, [
                        'name' => 'dimension', 'in' => 'path', 'required' => true,
                        'description' => 'What to break the visits down by.',
                        'schema' => ['type' => 'string', 'enum' => Breakdowns::names()],
                    ]],
                    'get' => self::operation('Statistics', 'getBreakdown', 'Visits by page, source, country, browser…', TokenAbility::StatsRead, [
                        ...self::period(),
                        ...self::listing(['value', 'pageviews', 'visitors', 'count', 'source'], 'pageviews'),
                    ], self::ok([
                        'type' => 'object',
                        'properties' => ['data' => ['type' => 'array', 'items' => ['$ref' => '#/components/schemas/BreakdownRow']], 'meta' => ['$ref' => '#/components/schemas/ListMeta']],
                    ])),
                ],
                '/sites/{site}/countries' => [
                    'parameters' => [$site],
                    'get' => self::operation('Statistics', 'getCountries', 'Visits per country, named in the owner\'s language', TokenAbility::StatsRead, self::period(), self::ok([
                        'type' => 'object',
                        'properties' => [
                            'data' => ['type' => 'array', 'items' => ['type' => 'object', 'properties' => ['code' => ['type' => 'string', 'example' => 'IT'], 'label' => ['type' => 'string', 'example' => 'Italy'], 'pageviews' => ['type' => 'integer'], 'visitors' => ['type' => 'integer']]]],
                            'meta' => ['$ref' => '#/components/schemas/PeriodMeta'],
                        ],
                    ])),
                ],
                '/sites/{site}/events' => [
                    'parameters' => [$site],
                    'get' => self::operation('Statistics', 'listEvents', 'Every occurrence of the custom events, with their properties', TokenAbility::StatsRead, [
                        ...self::period(),
                        ...self::listing(['occurred_at', 'name', 'visitor_id', 'path'], 'occurred_at'),
                    ], self::ok([
                        'type' => 'object',
                        'properties' => ['data' => ['type' => 'array', 'items' => ['$ref' => '#/components/schemas/Event']], 'meta' => ['$ref' => '#/components/schemas/ListMeta']],
                    ])),
                ],
                '/sites/{site}/realtime' => [
                    'parameters' => [$site],
                    'get' => self::operation('Statistics', 'getRealtime', 'Active visitors, the last five minutes and the last thirty, minute by minute', TokenAbility::StatsRead, self::filters(), self::ok(['$ref' => '#/components/schemas/Realtime'])),
                ],
                '/sites/{site}/filter-options/{filter}' => [
                    'parameters' => [$site, [
                        'name' => 'filter', 'in' => 'path', 'required' => true, 'description' => 'The filter whose values to list.',
                        'schema' => ['type' => 'string', 'enum' => array_keys(AnalyticsFilters::API_KEYS)],
                    ]],
                    'get' => self::operation('Statistics', 'listFilterOptions', 'The values a filter can take in the period', TokenAbility::StatsRead, [
                        ...self::period(false),
                        self::query('q', 'Part of the value.'),
                        self::query('limit', 'At most this many values (1–100, default 50).', 'integer'),
                    ], self::ok([
                        'type' => 'object',
                        'properties' => ['data' => ['type' => 'array', 'items' => ['type' => 'object', 'properties' => ['value' => ['type' => 'string'], 'label' => ['type' => 'string']]]]],
                    ])),
                ],
                '/sites/{site}/goals' => [
                    'parameters' => [$site],
                    'get' => self::operation('Goals', 'listGoals', 'The goals of a site and their conversions in the period', TokenAbility::StatsRead, self::period(), self::ok([
                        'type' => 'object',
                        'properties' => ['data' => ['type' => 'array', 'items' => ['$ref' => '#/components/schemas/GoalStats']], 'meta' => ['$ref' => '#/components/schemas/PeriodMeta']],
                    ])),
                    'post' => self::operation('Goals', 'createGoal', 'Follow a custom event as a goal', TokenAbility::SitesWrite, [], self::created('#/components/schemas/Goal'), [
                        'type' => 'object', 'required' => ['label', 'event_name'],
                        'properties' => ['label' => ['type' => 'string', 'maxLength' => 255, 'example' => 'Newsletter signup'], 'event_name' => ['type' => 'string', 'maxLength' => 128, 'example' => 'signup']],
                    ]),
                ],
                '/sites/{site}/goals/{goal}' => [
                    'parameters' => [$site, ['name' => 'goal', 'in' => 'path', 'required' => true, 'schema' => ['type' => 'integer']]],
                    'delete' => self::operation('Goals', 'deleteGoal', 'Delete a goal and the events recorded under its name', TokenAbility::SitesWrite, [], ['204' => ['description' => 'Deleted.']]),
                ],
                '/sites/{site}/exports' => [
                    'parameters' => [$site],
                    'post' => self::operation('Exports', 'createExport', 'Ask for an Excel export of the period and filters', TokenAbility::ExportsWrite, self::period(), [
                        '202' => ['description' => 'Queued: follow `links.self` until `status` is `completed`.', 'content' => ['application/json' => ['schema' => ['type' => 'object', 'properties' => ['data' => ['$ref' => '#/components/schemas/Export']]]]]],
                    ]),
                ],
                '/sites/{site}/exports/{export}' => [
                    'parameters' => [$site, ['name' => 'export', 'in' => 'path', 'required' => true, 'schema' => ['type' => 'string', 'format' => 'uuid']]],
                    'get' => self::operation('Exports', 'getExport', 'Where an export stands', TokenAbility::ExportsWrite, [], self::ok(['type' => 'object', 'properties' => ['data' => ['$ref' => '#/components/schemas/Export']]])),
                ],
                '/sites/{site}/exports/{export}/download' => [
                    'parameters' => [$site, ['name' => 'export', 'in' => 'path', 'required' => true, 'schema' => ['type' => 'string', 'format' => 'uuid']]],
                    'get' => self::operation('Exports', 'downloadExport', 'The workbook (for seven days)', TokenAbility::ExportsWrite, [], [
                        '200' => ['description' => 'The XLSX file.', 'content' => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => ['schema' => ['type' => 'string', 'format' => 'binary']]]],
                        '404' => ['description' => 'Not ready, expired, or not found.'],
                    ]),
                ],
                '/users' => [
                    'get' => self::operation('Users', 'listUsers', 'List the users', TokenAbility::UsersRead, [
                        self::query('search', 'Part of the name or the email.'),
                        ['name' => 'role', 'in' => 'query', 'schema' => ['type' => 'string', 'enum' => ['admin', 'base']]],
                        self::perPage(),
                        self::query('page', 'The page.', 'integer'),
                    ], self::ok(self::paginated('#/components/schemas/User'))),
                    'post' => self::operation('Users', 'createUser', 'Create a user', TokenAbility::UsersWrite, [], self::created('#/components/schemas/User'), ['$ref' => '#/components/schemas/UserInput']),
                ],
                '/users/{user}' => [
                    'parameters' => [['name' => 'user', 'in' => 'path', 'required' => true, 'schema' => ['type' => 'integer']]],
                    'get' => self::operation('Users', 'getUser', 'A user', TokenAbility::UsersRead, [], self::ok(['type' => 'object', 'properties' => ['data' => ['$ref' => '#/components/schemas/User']]])),
                    'patch' => self::operation('Users', 'updateUser', 'Change a user: only the fields sent', TokenAbility::UsersWrite, [], self::ok(['type' => 'object', 'properties' => ['data' => ['$ref' => '#/components/schemas/User']]]), ['$ref' => '#/components/schemas/UserInput']),
                    'put' => self::operation('Users', 'replaceUser', 'Change a user (same as PATCH)', TokenAbility::UsersWrite, [], self::ok(['type' => 'object', 'properties' => ['data' => ['$ref' => '#/components/schemas/User']]]), ['$ref' => '#/components/schemas/UserInput']),
                    'delete' => self::operation('Users', 'deleteUser', 'Delete a user (not yourself, nor someone who created sites)', TokenAbility::UsersWrite, [], ['204' => ['description' => 'Deleted.'], '409' => ['description' => 'The user created sites.']]),
                ],
            ],
            'components' => [
                'securitySchemes' => [
                    'token' => ['type' => 'http', 'scheme' => 'bearer', 'description' => 'A personal access token from Settings → API tokens.'],
                ],
                'responses' => [
                    'Unauthenticated' => ['description' => 'No token, or a token that is not valid any more.', 'content' => ['application/json' => ['schema' => ['$ref' => '#/components/schemas/Error']]]],
                    'Forbidden' => ['description' => 'The token lacks the ability, or its owner may not do this.', 'content' => ['application/json' => ['schema' => ['$ref' => '#/components/schemas/Error']]]],
                    'NotFound' => ['description' => 'Not found.', 'content' => ['application/json' => ['schema' => ['$ref' => '#/components/schemas/Error']]]],
                    'Invalid' => ['description' => 'The request is not valid.', 'content' => ['application/json' => ['schema' => ['$ref' => '#/components/schemas/ValidationError']]]],
                    'TooManyRequests' => ['description' => 'Too many requests: wait for `Retry-After` seconds.'],
                ],
                'schemas' => self::schemas(),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function schemas(): array
    {
        $totals = [
            'type' => 'object',
            'properties' => [
                'visitors' => ['type' => 'integer', 'description' => 'Unique visitors.'],
                'pageviews' => ['type' => 'integer'],
                'avg_duration_seconds' => ['type' => ['number', 'null'], 'description' => 'Average time on page.'],
                'outbound_clicks' => ['type' => 'integer'],
                'pages_per_visitor' => ['type' => ['number', 'null']],
                'outbound_rate' => ['type' => ['number', 'null'], 'description' => 'Outbound clicks per 100 pageviews.'],
            ],
        ];

        return [
            'Error' => ['type' => 'object', 'properties' => ['message' => ['type' => 'string']]],
            'ValidationError' => ['type' => 'object', 'properties' => ['message' => ['type' => 'string'], 'errors' => ['type' => 'object', 'additionalProperties' => ['type' => 'array', 'items' => ['type' => 'string']]]]],
            'Me' => ['type' => 'object', 'properties' => ['data' => ['type' => 'object', 'properties' => [
                'user' => ['$ref' => '#/components/schemas/User'],
                'token' => ['type' => 'object', 'properties' => ['name' => ['type' => 'string'], 'abilities' => ['type' => 'array', 'items' => ['type' => 'string', 'enum' => TokenAbility::all()]], 'expires_at' => ['type' => ['string', 'null'], 'format' => 'date-time']]],
            ]]]],
            'Site' => ['type' => 'object', 'properties' => [
                'key' => ['type' => 'string', 'format' => 'uuid'],
                'name' => ['type' => 'string', 'example' => 'Pixel Notes'],
                'allowed_domains' => ['type' => 'array', 'items' => ['type' => 'string'], 'example' => ['pixelnotes.example', 'www.pixelnotes.example']],
                'tracking' => ['type' => 'object', 'properties' => ['script_url' => ['type' => 'string', 'format' => 'uri'], 'snippet' => ['type' => 'string', 'description' => 'The code to paste before </body>.']]],
                'created_at' => ['type' => 'string', 'format' => 'date-time'],
                'updated_at' => ['type' => 'string', 'format' => 'date-time'],
                'links' => ['type' => 'object', 'properties' => ['self' => ['type' => 'string', 'format' => 'uri'], 'dashboard' => ['type' => 'string', 'format' => 'uri']]],
            ]],
            'SiteInput' => ['type' => 'object', 'required' => ['name', 'allowed_domains'], 'properties' => [
                'name' => ['type' => 'string', 'maxLength' => 255],
                'allowed_domains' => ['oneOf' => [['type' => 'array', 'items' => ['type' => 'string']], ['type' => 'string', 'description' => 'Comma-separated.']], 'description' => 'The domains allowed to send data; their subdomains are accepted too.'],
            ]],
            'Totals' => $totals,
            'Point' => ['type' => 'object', 'properties' => [
                'date' => ['type' => 'string', 'description' => '`Y-m-d`, or `Y-m-d H:00:00` per hour, in the owner\'s timezone.'],
                'pageviews' => ['type' => 'integer'],
                'visitors' => ['type' => 'integer'],
            ]],
            'PeriodMeta' => ['type' => 'object', 'properties' => [
                'site' => ['type' => 'string', 'format' => 'uuid'],
                'range' => ['type' => 'string', 'enum' => UserAnalyticsRange::RANGES],
                'from' => ['type' => 'string', 'format' => 'date'],
                'to' => ['type' => 'string', 'format' => 'date'],
                'timezone' => ['type' => 'string', 'example' => 'Europe/Rome'],
                'filters' => ['type' => 'object', 'additionalProperties' => ['type' => 'string']],
            ]],
            'ListMeta' => ['allOf' => [['$ref' => '#/components/schemas/PeriodMeta'], ['type' => 'object', 'properties' => [
                'current_page' => ['type' => 'integer'],
                'per_page' => ['type' => 'integer'],
                'total' => ['type' => 'integer', 'description' => 'Rows matching `search`.'],
                'unfiltered_total' => ['type' => 'integer'],
                'last_page' => ['type' => 'integer'],
            ]]]],
            'Summary' => ['type' => 'object', 'properties' => [
                'data' => ['type' => 'object', 'properties' => [
                    'totals' => ['$ref' => '#/components/schemas/Totals'],
                    'previous' => ['type' => ['object', 'null'], 'properties' => [
                        'period' => ['type' => 'object', 'properties' => ['from' => ['type' => 'string', 'format' => 'date'], 'to' => ['type' => 'string', 'format' => 'date']]],
                        'totals' => ['$ref' => '#/components/schemas/Totals'],
                    ]],
                    'granularity' => ['type' => 'string', 'enum' => ['hour', 'day']],
                    'series' => ['type' => 'array', 'items' => ['$ref' => '#/components/schemas/Point']],
                ]],
                'meta' => ['$ref' => '#/components/schemas/PeriodMeta'],
            ]],
            'BreakdownRow' => ['type' => 'object', 'properties' => [
                'value' => ['description' => 'The page, the source, the country code…', 'oneOf' => [['type' => 'string'], ['type' => 'integer']]],
                'label' => ['type' => 'string', 'description' => 'countries, networks, visitor_types: a readable name.'],
                'organization' => ['type' => 'string', 'description' => 'networks: the owner of the network.'],
                'source' => ['type' => 'string', 'description' => 'outbound_links: where the visit came from.'],
                'pageviews' => ['type' => 'integer'],
                'visitors' => ['type' => 'integer'],
                'count' => ['type' => 'integer', 'description' => 'events: occurrences.'],
            ]],
            'Event' => ['type' => 'object', 'properties' => [
                'occurred_at' => ['type' => 'string', 'format' => 'date-time'],
                'name' => ['type' => 'string', 'example' => 'purchase'],
                'visitor_id' => ['type' => 'string'],
                'path' => ['type' => ['string', 'null']],
                'properties' => ['type' => 'object', 'additionalProperties' => ['type' => 'string'], 'example' => ['plan' => 'pro', 'price' => '29.99']],
            ]],
            'Realtime' => ['type' => 'object', 'properties' => ['data' => ['type' => 'object', 'properties' => [
                'generated_at' => ['type' => 'string', 'format' => 'date-time'],
                'active_visitors' => ['type' => 'integer', 'description' => 'Visitors seen in the last five minutes.'],
                'pageviews_last_5m' => ['type' => 'integer'],
                'series' => ['type' => 'array', 'items' => ['type' => 'object', 'properties' => ['minute' => ['type' => 'string'], 'pageviews' => ['type' => 'integer'], 'visitors' => ['type' => 'integer']]]],
                'recent' => ['type' => 'array', 'items' => ['type' => 'object', 'properties' => ['path' => ['type' => 'string'], 'country' => ['type' => ['string', 'null']], 'seconds_ago' => ['type' => 'integer']]]],
            ]]]],
            'Goal' => ['type' => 'object', 'properties' => ['id' => ['type' => 'integer'], 'label' => ['type' => 'string'], 'event_name' => ['type' => 'string'], 'created_at' => ['type' => 'string', 'format' => 'date-time']]],
            'GoalStats' => ['type' => 'object', 'properties' => ['id' => ['type' => 'integer'], 'label' => ['type' => 'string'], 'event_name' => ['type' => 'string'], 'conversions' => ['type' => 'integer'], 'visitors' => ['type' => 'integer']]],
            'Export' => ['type' => 'object', 'properties' => [
                'id' => ['type' => 'string', 'format' => 'uuid'],
                'status' => ['type' => 'string', 'enum' => ['pending', 'processing', 'completed', 'failed']],
                'range' => ['type' => 'string'],
                'from' => ['type' => ['string', 'null'], 'format' => 'date'],
                'to' => ['type' => ['string', 'null'], 'format' => 'date'],
                'filters' => ['type' => 'object', 'additionalProperties' => ['type' => 'string']],
                'error' => ['type' => ['string', 'null']],
                'created_at' => ['type' => 'string', 'format' => 'date-time'],
                'expires_at' => ['type' => 'string', 'format' => 'date-time'],
                'links' => ['type' => 'object', 'properties' => ['self' => ['type' => 'string', 'format' => 'uri'], 'download' => ['type' => ['string', 'null'], 'format' => 'uri']]],
            ]],
            'User' => ['type' => 'object', 'properties' => [
                'id' => ['type' => 'integer'],
                'name' => ['type' => 'string'],
                'email' => ['type' => 'string', 'format' => 'email'],
                'role' => ['type' => 'string', 'enum' => ['admin', 'base']],
                'locale' => ['type' => 'string', 'enum' => ['en', 'it', 'fr', 'de', 'es']],
                'timezone' => ['type' => 'string'],
                'two_factor_enabled' => ['type' => 'boolean', 'description' => 'An authenticator app is asked for after the password.'],
                'email_codes_enabled' => ['type' => 'boolean', 'description' => 'A code sent by email is asked for after the password.'],
                'passkeys' => ['type' => 'integer', 'description' => 'Passkeys that sign this user in without a password.'],
                'sites' => ['type' => 'array', 'items' => ['type' => 'string', 'format' => 'uuid'], 'description' => 'Base users: the keys of the sites they see.'],
                'last_login_at' => ['type' => ['string', 'null'], 'format' => 'date-time'],
                'created_at' => ['type' => 'string', 'format' => 'date-time'],
            ]],
            'UserInput' => ['type' => 'object', 'properties' => [
                'name' => ['type' => 'string'],
                'email' => ['type' => 'string', 'format' => 'email'],
                'password' => ['type' => 'string', 'format' => 'password', 'description' => 'Required when creating.'],
                'role' => ['type' => 'string', 'enum' => ['admin', 'base']],
                'locale' => ['type' => 'string', 'enum' => ['en', 'it', 'fr', 'de', 'es']],
                'timezone' => ['type' => 'string', 'example' => 'Europe/Rome'],
                'sites' => ['type' => 'array', 'items' => ['type' => 'string', 'format' => 'uuid']],
            ]],
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $parameters
     * @param  array<string, mixed>  $responses
     * @param  array<string, mixed>|null  $body
     * @return array<string, mixed>
     */
    private static function operation(string $tag, string $id, string $summary, ?string $ability, array $parameters, array $responses, ?array $body = null): array
    {
        $operation = [
            'tags' => [$tag],
            'operationId' => $id,
            'summary' => $summary,
        ];

        if ($ability !== null) {
            $operation['description'] = "Token ability: `{$ability}`.";
            $operation['x-ability'] = $ability;
        }

        if ($parameters !== []) {
            $operation['parameters'] = $parameters;
        }

        if ($body !== null) {
            $operation['requestBody'] = ['required' => true, 'content' => ['application/json' => ['schema' => $body]]];
        }

        $operation['responses'] = $responses + [
            '401' => ['$ref' => '#/components/responses/Unauthenticated'],
            '403' => ['$ref' => '#/components/responses/Forbidden'],
            '404' => ['$ref' => '#/components/responses/NotFound'],
            '422' => ['$ref' => '#/components/responses/Invalid'],
            '429' => ['$ref' => '#/components/responses/TooManyRequests'],
        ];

        return $operation;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private static function period(bool $withFilters = true): array
    {
        return [
            ['name' => 'range', 'in' => 'query', 'description' => 'A preset period (default 7d), or `custom` with `from` and `to`. `7d` and the others end today and start that long ago.', 'schema' => ['type' => 'string', 'enum' => UserAnalyticsRange::RANGES, 'default' => '7d']],
            ['name' => 'from', 'in' => 'query', 'description' => 'First day of a custom period. Given with `to` and no `range`, the period is custom.', 'schema' => ['type' => 'string', 'format' => 'date']],
            ['name' => 'to', 'in' => 'query', 'description' => 'Last day of a custom period (at most '.UserAnalyticsRange::MAX_CUSTOM_DAYS.' days after `from`).', 'schema' => ['type' => 'string', 'format' => 'date']],
            ...($withFilters ? self::filters() : []),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private static function filters(): array
    {
        return [[
            'name' => 'filter',
            'in' => 'query',
            'style' => 'deepObject',
            'explode' => true,
            'description' => 'Filters, all of which must match: `filter[source]=google&filter[device]=mobile`. `is_bot` takes 1 or 0, `asn` a number, `country` a two-letter code, `search` an on-site search term.',
            'schema' => [
                'type' => 'object',
                'properties' => array_fill_keys(array_keys(AnalyticsFilters::API_KEYS), ['type' => 'string']),
                'additionalProperties' => false,
            ],
        ]];
    }

    /**
     * @param  list<string>  $sort
     * @return list<array<string, mixed>>
     */
    private static function listing(array $sort, string $default): array
    {
        return [
            self::query('search', 'Part of the value.'),
            ['name' => 'sort', 'in' => 'query', 'description' => 'The column to sort by (default '.$default.'); not every column exists for every list.', 'schema' => ['type' => 'string', 'enum' => $sort]],
            ['name' => 'direction', 'in' => 'query', 'schema' => ['type' => 'string', 'enum' => ['asc', 'desc'], 'default' => 'desc']],
            self::query('page', 'The page.', 'integer'),
            self::perPage(25),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function perPage(int $default = 50): array
    {
        return ['name' => 'per_page', 'in' => 'query', 'description' => 'Rows per page (at most '.config('api.max_per_page').').', 'schema' => ['type' => 'integer', 'default' => $default, 'minimum' => 1, 'maximum' => config('api.max_per_page')]];
    }

    /**
     * @return array<string, mixed>
     */
    private static function query(string $name, string $description, string $type = 'string'): array
    {
        return ['name' => $name, 'in' => 'query', 'description' => $description, 'schema' => ['type' => $type]];
    }

    /**
     * @param  array<string, mixed>  $schema
     * @return array<string, mixed>
     */
    private static function ok(array $schema): array
    {
        return ['200' => ['description' => 'OK.', 'content' => ['application/json' => ['schema' => $schema]]]];
    }

    /**
     * @return array<string, mixed>
     */
    private static function created(string $ref): array
    {
        return ['201' => ['description' => 'Created.', 'content' => ['application/json' => ['schema' => ['type' => 'object', 'properties' => ['data' => ['$ref' => $ref]]]]]]];
    }

    /**
     * @return array<string, mixed>
     */
    private static function paginated(string $ref): array
    {
        return ['type' => 'object', 'properties' => [
            'data' => ['type' => 'array', 'items' => ['$ref' => $ref]],
            'links' => ['type' => 'object', 'properties' => ['first' => ['type' => ['string', 'null']], 'last' => ['type' => ['string', 'null']], 'prev' => ['type' => ['string', 'null']], 'next' => ['type' => ['string', 'null']]]],
            'meta' => ['type' => 'object', 'properties' => ['current_page' => ['type' => 'integer'], 'last_page' => ['type' => 'integer'], 'per_page' => ['type' => 'integer'], 'total' => ['type' => 'integer']]],
        ]];
    }
}
