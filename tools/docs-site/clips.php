<?php

/**
 * The clips of the site: short scenes played over the real screenshots of docs/img/shots/ (assets/site.js).
 *
 * A shot: img (the screenshot), cam [scale, focus x, focus y] (the camera: 1 shows the whole width, the focus is
 * a fraction of the picture that the stage centres on), cur [x, y] (where the cursor goes, fractions of the
 * picture, or null), click (the cursor clicks), cap (the caption), ms (how long it lasts).
 *
 * The positions come from boxes.json, which shots.mjs writes when it takes the screenshots: when a screen moves,
 * take the shots again and check the clips that use it.
 */

return [
    'glance' => [
        'title' => 'Every site at a glance',
        'sub' => 'The period, who is online, a trend per site',
        'shots' => [
            ['img' => 'dashboard', 'cam' => [1, .5, 0], 'cur' => [.28, .24], 'cap' => 'All your sites together: visitors and pageviews against the period before.', 'ms' => 2800],
            ['img' => 'dashboard', 'cam' => [1.5, .5, .42], 'cur' => [.32, .43], 'cap' => 'A card per site, with its trend and who is on it right now.', 'ms' => 2800],
            ['img' => 'dashboard', 'cam' => [1.5, .6, .9], 'cur' => [.85, .93], 'cap' => 'And the latest pageviews, across every site, as they come.', 'ms' => 2800],
        ],
    ],
    'site' => [
        'title' => 'Open a site',
        'sub' => 'Six figures, a chart, the top pages and sources',
        'shots' => [
            ['img' => 'site', 'cam' => [1, .5, 0], 'cur' => [.26, .36], 'cap' => 'Visitors, pageviews, time on page, pages per visitor, outbound clicks and rate.', 'ms' => 2800],
            ['img' => 'site', 'cam' => [1.7, .4, .34], 'cur' => [.3, .39], 'cap' => 'Each one against the period just before: up, down, by how much.', 'ms' => 2800],
            ['img' => 'site', 'cam' => [1.3, .59, .7], 'cur' => [.79, .58], 'cap' => 'Day by day — or hour by hour for a single day — in your time zone.', 'ms' => 2800],
            ['img' => 'site', 'cam' => [1.6, .5, .2], 'cur' => [.53, .204], 'click' => true, 'cap' => 'Nine tabs: content, traffic, campaigns, technology, geography, visitors, events.', 'ms' => 2800],
        ],
    ],
    'narrow' => [
        'title' => 'Narrow it down',
        'sub' => 'Any period, 21 filters, every figure follows',
        'shots' => [
            ['img' => 'site-period', 'cam' => [1.7, .66, .25], 'cur' => [.614, .388], 'click' => true, 'cap' => 'Today, yesterday, the last 7 or 30 days, 3, 6 or 12 months — or any two days.', 'ms' => 2800],
            ['img' => 'site-filter-menu', 'cam' => [1.8, .3, .4], 'cur' => [.295, .59], 'click' => true, 'cap' => 'Filter by page, source, campaign, event, device, country, network…', 'ms' => 2800],
            ['img' => 'site-filter-values', 'cam' => [1.8, .3, .35], 'cur' => [.295, .387], 'click' => true, 'cap' => 'The values come from your own data: pick one, or type to search.', 'ms' => 2600],
            ['img' => 'site-filtered', 'cam' => [1, .5, 0], 'cur' => [.426, .256], 'cap' => 'One campaign, on phones only: every figure, chart and table follows.', 'ms' => 3000],
        ],
    ],
    'live' => [
        'title' => 'Watch it live',
        'sub' => 'The last five minutes, the last thirty',
        'shots' => [
            ['img' => 'site-realtime', 'cam' => [1, .5, 0], 'cur' => [.33, .41], 'cap' => 'Who is on the site right now, refreshed every ten seconds.', 'ms' => 2600],
            ['img' => 'site-realtime', 'cam' => [1.6, .45, .55], 'cur' => [.45, .6], 'cap' => 'The last thirty minutes, minute by minute.', 'ms' => 2600],
            ['img' => 'site-realtime', 'cam' => [1.8, .86, .45], 'cur' => [.85, .45], 'cap' => 'The latest pageviews: which page, from which country, how long ago.', 'ms' => 2800],
            ['img' => 'site-geo', 'cam' => [1, .5, 0], 'cur' => [.47, .26], 'cap' => 'And where the visitors are, on a map shaded by visits.', 'ms' => 2800],
        ],
    ],
    'setup' => [
        'title' => 'Add a site',
        'sub' => 'A name, its domains, one line of code',
        'shots' => [
            ['img' => 'sites', 'cam' => [1, .5, 0], 'cur' => [.947, .109], 'click' => true, 'cap' => 'Every site, its allowed domains and when it last heard from a visitor.', 'ms' => 2600],
            ['img' => 'site-create', 'cam' => [1.6, .5, .45], 'cur' => [.5, .55], 'cap' => 'A name, and the domains allowed to send data.', 'ms' => 2800],
            ['img' => 'site-snippet', 'cam' => [1.6, .5, .5], 'cur' => [.674, .51], 'click' => true, 'cap' => 'Paste the code before </body>: one line, and no cookies.', 'ms' => 3000],
            ['img' => 'site-events', 'cam' => [1.3, .5, .4], 'cur' => [.944, .324], 'cap' => 'Send events from your pages, and follow them as goals.', 'ms' => 2800],
        ],
    ],
    'team' => [
        'title' => 'Bring the team',
        'sub' => 'Roles, single sign-on, passkeys, API tokens',
        'shots' => [
            ['img' => 'users', 'cam' => [1, .5, 0], 'cur' => [.6, .4], 'cap' => 'Administrators see everything; base users, the sites assigned to them.', 'ms' => 2600],
            ['img' => 'sso', 'cam' => [1.3, .55, .35], 'cur' => [.43, .242], 'cap' => 'Sign in with Entra ID, Google, Okta, Keycloak — any OpenID Connect provider.', 'ms' => 3000],
            ['img' => 'security', 'cam' => [1.35, .62, .42], 'cur' => [.85, .44], 'cap' => 'A second factor each: a passkey, an authenticator app or a code by email.', 'ms' => 3000],
            ['img' => 'api-tokens', 'cam' => [1.3, .55, .4], 'cur' => [.6, .6], 'cap' => 'Tokens for the REST API, with only the permissions you give them.', 'ms' => 2800],
            ['img' => 'dashboard-dark', 'cam' => [1, .5, 0], 'cur' => null, 'cap' => 'Light or dark, in five languages, on a phone too.', 'ms' => 2400],
        ],
    ],
    'access' => [
        'title' => 'One account, every door',
        'sub' => 'Single sign-on with roles, and an audit log',
        'shots' => [
            ['img' => 'login', 'cam' => [1.6, .25, .38], 'cur' => [.244, .377], 'click' => true, 'cap' => 'Continue with Checkin — or Entra ID, Google, Okta, Keycloak, any OpenID Connect provider.', 'ms' => 2800],
            ['img' => 'sso-provider', 'cam' => [1.5, .8, .32], 'cur' => [.78, .352], 'cap' => 'The roles claim of the provider chooses the role: admin → Administrator, member → Base user.', 'ms' => 3200],
            ['img' => 'sso-provider', 'cam' => [1.5, .8, .52], 'cur' => [.977, .497], 'click' => true, 'cap' => 'Follow the provider at every sign-in, or only when the account is created.', 'ms' => 2800],
            ['img' => 'audit', 'cam' => [1.25, .5, .45], 'cur' => [.39, .862], 'cap' => 'The audit log: who signed in, who tried, and who changed what.', 'ms' => 3000],
        ],
    ],
];
