# IndieStats

**Version 2** — [Changelog](CHANGELOG.md) · [Upgrading from 1.x](UPGRADING.md) · [Website & docs](https://indiestats.web.ap.it/)

Privacy-friendly web analytics you host yourself, built with Laravel. One installation measures as many sites as you like: pageviews, sources, campaigns, countries, devices, custom events and goals, in real time and over any period — without cookies and without sending anything to anyone else. A fast interface in five languages, single sign-on with any OpenID Connect provider, a REST API, Excel exports, and updates that install themselves.

![The IndieStats dashboard: visitors and pageviews of every site, who is online right now, and a trend for each site](docs/img/shots/dashboard-1080.webp)

> The screenshots in this README come from a real installation seeded with the built-in demo (`DemoDataSeeder`): five fictional sites with a year of generated traffic. See [Try the demo](#try-the-demo).

---

## Contents

- [Features](#features)
- [Requirements](#requirements)
- [Installation](#installation)
- [Try the Demo](#try-the-demo)
- [Tracking Your Sites](#tracking-your-sites)
- [Custom Events & Goals](#custom-events--goals)
- [What Is Collected](#what-is-collected)
- [Reading the Statistics](#reading-the-statistics)
- [Filters](#filters)
- [Excel Exports](#excel-exports)
- [Users & Roles](#users--roles)
- [Sign-in & Security](#sign-in--security)
- [Single Sign-On](#single-sign-on)
- [Audit Log](#audit-log)
- [REST API](#rest-api)
- [MCP Server](#mcp-server)
- [Languages & Time Zones](#languages--time-zones)
- [Configuration](#configuration)
- [Geolocation](#geolocation)
- [Scheduler, Queue & Backups](#scheduler-queue--backups)
- [Updates](#updates)
- [Production](#production)
- [Deploying with Cipi](#deploying-with-cipi)
- [Public Endpoints](#public-endpoints)
- [Development](#development)
- [Troubleshooting](#troubleshooting)
- [Tech Stack](#tech-stack)
- [License](#license)

---

## Features

| Area | What you get |
| --- | --- |
| **Tracking** | A small async script with a pixel for browsers without JavaScript; no cookies — a random ID kept by each browser; pageviews, time on page, outbound clicks, UTM tags, on-site searches, page title, query string, language and time zone |
| **Events & goals** | Custom events with up to 20 properties from any page; goals that follow an event, with conversions and the visitors who reached them |
| **Many sites** | One dashboard for all of them, with live visitor counts and a trend per site; each site with its own allowed domains and tracking code |
| **Analytics** | Nine tabs per site — Summary, Real time, Content, Traffic, Campaigns, Technology, Geography, Visitors, Events — with every figure compared with the period before |
| **Periods** | Today and yesterday hour by hour, the last 7 or 30 days, 3, 6 or 12 months, or any two days you pick; days follow each user's time zone |
| **Filters** | 21 filters with values from your own data, applied to every figure, chart, table, real-time view and export; a click on a row filters by it |
| **Real time** | Who is on a site in the last five minutes, the last thirty minute by minute, and the latest pageviews |
| **Geography & networks** | A world map and a country table (MaxMind GeoLite2), and the provider of each connection (DB-IP ASN Lite) — both optional |
| **Exports** | An Excel file of the period and the filters, one sheet per breakdown, built in the background in the user's language |
| **People** | Administrators and base users who see only the sites assigned to them; a second factor of their choice — authenticator app, passkey or codes by email; single sign-on with any OpenID Connect provider |
| **REST API** | Versioned (`/api/v1`), described with OpenAPI, personal tokens with only the permissions you give them |
| **MCP server** | The same figures for AI clients — Claude Code, Cursor, VS Code — at `/mcp`, and one address per site; a token that opens one site only; totals, never single visitors |
| **Interface** | shadcn/ui on React: light and dark, <kbd>⌘K</kbd> to jump anywhere, on a phone too, in English, Italian, French, German and Spanish |
| **Operations** | Data retention, GeoIP and ASN downloads, backups and self-updates on the scheduler; a realistic demo; a test suite that runs in CI |

![A site in IndieStats: visitors, pageviews, time on page and outbound clicks against the period before, a daily chart, top pages and top sources](docs/img/shots/site-1080.webp)

---

## Requirements

- PHP 8.6 (8.4 or newer) with the usual Laravel extensions (`openssl`, `pdo`, `mbstring`, `tokenizer`, `xml`, `ctype`, `json`, `fileinfo`, `zip`, `gd`)
- Composer 2
- Node.js 22 or newer and npm — only to build the interface; the built files are part of every release
- SQLite (the default), MySQL/MariaDB or PostgreSQL
- A queue worker for the Excel exports and a cron entry for the scheduler
- `tar`, to unpack the GeoIP database

---

## Installation

```bash
git clone https://github.com/andreapollastri/indiestats.git
cd indiestats
composer run setup
```

`composer run setup` installs the PHP and Node dependencies, builds the interface, creates `.env`, generates the application key and runs the migrations (SQLite by default: set `DB_*` in `.env` first for another database).

Create the first administrator — nobody can sign up on their own, administrators add people from **Users**:

```bash
php artisan db:seed   # admin@users.test / password — change both after signing in
```

Serve the application (`php artisan serve`, or Laravel Herd) and sign in. In production, set `APP_URL` to the address the tracking code will use, and start a queue worker and the scheduler: see [Production](#production).

Step by step, without the setup script:

```bash
composer install
npm install && npm run build
cp .env.example .env
php artisan key:generate
touch database/database.sqlite   # SQLite only
php artisan migrate
php artisan db:seed
```

---

## Try the Demo

The demo seeder builds a realistic, self-contained dataset: every screen has something to show without installing the snippet anywhere.

```bash
php artisan migrate:fresh --seed --seeder=DemoDataSeeder
```

Sign in as **admin@users.test** / **password**. You get:

- **Five fictional sites** with different audiences: a developer blog (Pixel Notes), open-source docs (Trailhead Docs), a European coffee shop (Northwind Coffee), a SaaS landing page (Fieldnote) and a design studio (Lumen Studio).
- **About 230,000 pageviews over the last year**, with growth, weekly and seasonal patterns, local time of day, returning visitors and multi-page sessions.
- **Coherent visitors**: country, language, time zone, provider, device, operating system and browser match each other, and browser versions age over the year.
- **Campaigns and spikes**: newsletter and paid-social campaigns, search ads, a Hacker News front page, a Reddit post and a Product Hunt launch.
- **Goals and funnels**: add to cart → checkout → purchase, signups, downloads and contact forms, with event properties.
- **Crawlers** (Googlebot, Bingbot, Applebot…), on-site searches and outbound clicks.
- **A team** of four more people, administrators and base users, with their languages and sites.
- **Live activity** in the last 30 minutes, so the real-time views have something to show.

Seeding takes about ten seconds on SQLite. The data is always the same, uses `.example` domains and documentation IP ranges, and never points at real websites or people. Running the seeder again replaces only the demo sites.

The real-time views show the last few minutes, so they empty out after a while. Fill them again before showing IndieStats to somebody:

```bash
php artisan db:seed --class=DemoLiveTrafficSeeder
```

Both demo seeders refuse to run when `APP_ENV=production`. For random bulk data, `FakeDataSeeder` creates five sites with 3,000 pageviews each over 18 months; it runs with `php artisan db:seed` when `SEED_FAKE_DATA=true`.

---

## Tracking Your Sites

### Add a site

**Sites → Add site**: a name, and the domains allowed to send data, separated by commas (`example.com, shop.example.com`). Subdomains of an allowed domain are accepted too. Data from any other origin is refused, so always list the domains in production.

![Adding a site: a name and the domains allowed to send data](docs/img/shots/site-create-1080.webp)

### Install the snippet

The tracking code comes right after, and is always one click away on the site's page (the `</>` button). Paste it before the closing `</body>` tag of every page, or once in your shared layout:

```html
<script async src="https://stats.example.com/i/1f9e81d5-d8d4-4fe2-95bc-0d7c546d647b.js"></script>
<noscript><img src="https://stats.example.com/collect/pixel.gif?k=1f9e81d5-d8d4-4fe2-95bc-0d7c546d647b&p=/" width="1" height="1" alt="" /></noscript>
```

The address is your `APP_URL`; the UUID is the site's public key. IndieStats sets no cookies. The first visits show up within seconds.

![The tracking code of a site, ready to copy](docs/img/shots/site-snippet-1080.webp)

### Local development

When `APP_ENV=local`, `localhost` and `127.0.0.1` are accepted as extra origins for every site. `TRACKING_EXTRA_ALLOWED_HOSTS` replaces them (an empty value turns them off). If your pages are served over HTTPS, `APP_URL` must be HTTPS too, or the browser blocks the script as mixed content.

---

## Custom Events & Goals

From any page with the snippet:

```javascript
indiestats.track('signup');

indiestats.track('purchase', {
    plan: 'pro',
    price: 29.99,
    currency: 'EUR',
});
```

An event takes up to 20 properties — strings, numbers or booleans, stored as text. The **Events** tab lists the events of the period, the visitors who sent them, and an event log with every occurrence, newest first, and its properties.

A **goal** follows one event: give it a name and the event it follows (**Add goal** on the Events tab). Its conversions and the visitors who reached it are counted for any period and with any filter; a filter on an event narrows every other tab to the visitors who sent it.

![The Events tab: goals with their conversions, the events of the period and the event log with properties](docs/img/shots/site-events-1080.webp)

---

## What Is Collected

| Data | Source | Notes |
| --- | --- | --- |
| Visitor ID | A random UUID in `localStorage` | Per site and browser; no cookies |
| Session ID | A random UUID in `sessionStorage` | Per tab; stored for analysis, not shown as a filter |
| Path, page title, query string | The page | Search terms are read from the `q`, `query` and `s` parameters |
| Referrer and source | `document.referrer` at the first page of the session | Told apart as `direct`, a known source (`google`, `reddit`, `twitter`…) or the referring host |
| UTM tags | The address of the first page | `utm_source`, `utm_medium`, `utm_campaign`, `utm_term`, `utm_content` |
| Language, time zone | The browser | `navigator.language` and the IANA time zone |
| Browser, version, operating system, device, crawler | The User-Agent | Crawlers keep their name, such as `Googlebot` |
| Country | A GeoLite2 lookup of the IP address | Optional: needs the GeoIP database |
| Network (ASN and organization) | A DB-IP ASN Lite lookup of the IP address | Optional: needs the ASN database |
| IP address | The request | Stored with the pageview for the lookups above, and deleted with it |
| Time on page | Sent when the tab is hidden or closed | Seconds, up to 24 hours |
| Outbound clicks | Clicks on links to other hosts | The target and the page |

Every pageview carries the source of the session's first page, so moving between the pages of a site never shows up as a traffic source.

Raw pageviews, events and outbound clicks are deleted after `ANALYTICS_RETENTION_DAYS` (375 by default) by a nightly job. Sites and goals are kept.

---

## Reading the Statistics

The **Dashboard** shows every site you can see: visitors and pageviews of the period against the period before, who is online right now, a trend for each site, and the latest pageviews across all of them.

A **site** opens on its Summary: visitors, pageviews, time on page, pages per visitor, outbound clicks and outbound rate, each one against the period before, a chart day by day (hour by hour for a single day), and the top pages and sources.

| Tab | What it shows |
| --- | --- |
| **Summary** | The figures above, the chart, top pages and top sources |
| **Real time** | Active visitors and pageviews in the last five minutes, the last thirty minute by minute, the latest pageviews; refreshed every ten seconds |
| **Content** | Pages, page titles, query strings and on-site searches |
| **Traffic** | Sources and outbound links |
| **Campaigns** | UTM source, medium, campaign, term and content |
| **Technology** | Browsers and their versions, operating systems, devices, languages, time zones and networks |
| **Geography** | A world map and the countries, with their names in your language |
| **Visitors** | Visitor IDs, and humans against bots and crawlers |
| **Events** | Goals, the events of the period and the event log |

![The Real time tab: active visitors, pageviews minute by minute and the latest pageviews](docs/img/shots/site-realtime-1080.webp)

Tables are sorted, searched and paginated on the server, so a site with millions of pageviews stays quick. A click on a value filters every tab by it.

### Periods

**Today** and **Yesterday** (hour by hour), the **last 7 or 30 days**, the **last 3, 6 or 12 months**, or any two days picked on the calendar — up to two years. Every figure is compared with the period of the same length just before. Periods and days begin at midnight in the time zone of whoever is looking.

![Choosing the period: presets on the left, any two days on the calendar](docs/img/shots/site-period-1080.webp)

### Going anywhere

<kbd>⌘K</kbd> (<kbd>Ctrl K</kbd>) opens the command palette: a site, a page, a new site, the theme. The sidebar lists your sites with their colour; the period, the filters and the tab are in the address, so a view can be bookmarked or sent to a colleague.

![The geography of a site in the dark theme](docs/img/shots/site-geo-dark-1080.webp)

---

## Filters

**Filter** on any site opens the list of what can be filtered, grouped; pick one and choose among the values found in your data, or type to search them. Filters narrow every tab, chart, table, real-time view and export, and stay in the address.

![The filter menu, grouped: content, traffic, campaigns, technology, place and visitor](docs/img/shots/site-filter-menu-1080.webp)

| Filter | What it matches |
| --- | --- |
| Page · Page title · Query string | The path, `document.title` and the query string of the page |
| Search term | The on-site search |
| Event | Visitors who sent a custom event |
| Source | The source or referring host of the session |
| UTM source · medium · campaign · term · content | Campaign tags |
| Device · Browser · Browser version · Operating system | From the User-Agent |
| Language · Time zone | From the browser |
| Country · Network | GeoIP country and ASN |
| Visitor · Visitor type | One visitor ID, or humans against bots |

![A site filtered by a campaign and by mobile devices: every figure follows](docs/img/shots/site-filtered-1080.webp)

---

## Excel Exports

**Export** on a site builds an Excel file (XLSX) of the period and the filters on screen: a summary sheet and one sheet per breakdown, with titles, headers and country names in the language of whoever asked for it. The file is built on the queue — a worker must be running — and offered for download as soon as it is ready. Downloads expire after seven days.

Exports can also be asked for through the [REST API](#rest-api).

---

## Users & Roles

| Role | Can do |
| --- | --- |
| **Administrator** | See and manage every site, manage users, set up geolocation and single sign-on, install updates |
| **Base user** | See the sites assigned to them, with their goals |

Administrators add people from **Users**: name, email, password, role and — for base users — the sites they see. People who sign in through [single sign-on](#single-sign-on) can be created at their first sign-in. A user who created sites cannot be deleted, and nobody can take away their own administrator role. The list shows each person's second factors, and **Remove the second factor** helps whoever lost theirs (see [Sign-in & Security](#sign-in--security)).

![Users: role, sites and last sign-in](docs/img/shots/users-1080.webp)

---

## Sign-in & Security

A password can leak: a second factor keeps the account safe when it does. Everyone picks theirs in **Settings → Security**, which asks for the password once more, and can use more than one.

| Second factor | How it works |
| --- | --- |
| **Authenticator app** | Scan a QR code with 1Password, Google Authenticator, Authy or any TOTP app; its 6-digit code is asked for after the password. Recovery codes sign in once each when the phone is lost. |
| **Passkey** | A fingerprint, a face or a security key (Touch ID, Windows Hello, a YubiKey, a password manager) signs in **without the password and the code**, and confirms the password where IndieStats asks for it. A passkey only works on the address it was made for, so it cannot be phished. |
| **Codes by email** | A 6-digit code sent to the person's address is asked for after the password. It is switched on with a first code, to prove the mailbox; each code works for 10 minutes, five times, in the browser that asked for it. |

When someone has both the app and codes by email, the app is asked first and the email is offered as the way in when the phone is not at hand. A provider of [single sign-on](#single-sign-on) that is told to ask for the second factor of IndieStats hands over to the app or to the code by email the same way.

![Settings → Security: the authenticator app, a passkey, codes by email and the password](docs/img/shots/security-1080.webp)

![Signing in: single sign-on, a passkey, or the email and password](docs/img/shots/login-1080.webp)

Lost the phone or the mailbox? An administrator chooses **Remove the second factor** for that person in **Users**: the app, its recovery codes, codes by email and passkeys go, and the password alone signs them in until they add a factor again.

- **Passkeys need HTTPS and a domain name** (or `localhost` in development), and belong to the host of `APP_URL`: changing that host makes the passkeys already registered stop working. The user handles they carry are derived from `PASSKEYS_USER_HANDLE_SECRET` (the application key by default).
- **Codes by email need mail**: configure `MAIL_*`. They are sent at once, not queued, in the person's language. Five codes can be asked for in a quarter of an hour, and ten wrong ones in an hour lock the codes of that person, whatever the browser.
- **Password reset** by email (configure `MAIL_*`).
- **Sign-in throttling**: five attempts a minute for each email and address; ten passkey attempts a minute.
- With *single sign-on only*, passkeys follow the password: administrators alone can use them.
- Nobody signs up alone: accounts come from an administrator, or from single sign-on when a provider is allowed to create them.

**Settings** gathers what belongs to each person: **Preferences** (language, time zone, theme), **Account** (name, email and the accounts at providers they signed in with), **Security** (password and second factors) and **API tokens**. Administrators also find **Geolocation** and **Single sign-on** there.

---

## Single Sign-On

**Settings → Single sign-on** (administrators) connects any OpenID Connect provider. Presets fill in the usual values for **Microsoft Entra ID, Google, Okta, Keycloak, Authentik, Pocket ID, Zitadel and [Checkin](https://github.com/andreapollastri/checkin)**; any other provider works from its issuer address.

1. **Add a provider** and register its **callback address** at the provider: `https://your-indiestats/auth/sso/{name}/callback`.
2. Paste the client ID and secret. **Test the connection** reads the provider's configuration without signing anybody in.
3. Decide who gets in: only people who already have an account, or everyone the provider vouches for — optionally only from some email domains — as base users or with a role read from a groups claim (below).

### Roles from the provider

IndieStats has two roles, **administrator** and **base user**. The provider can choose between them:

- **Claim that carries groups or roles** — the name of the claim in the ID token: `roles` with [Checkin](https://checkin.web.ap.it/), `groups` with Entra ID, Okta, Keycloak, Authentik and Pocket ID; a nested claim with dots, like `realm_access.roles`. Ask for it in the scopes when the provider needs that (`roles` with Checkin, `groups` with Okta).
- **Rules** — *value → role*, in order: the first value found in the claim wins, so put `admin` (or `analytics-admins`) before the others.
- **Role of new accounts** — what a new account gets when no rule matches (base user unless you say otherwise).
- **Follow the provider at every sign-in** — off, the rules apply only when the account is created and the role is then yours to change in **Users**; on, each sign-in applies them again, except when no rule matches (the role stays) and to the last administrator (never demoted).

![Single sign-on: a Checkin provider, the roles claim and its rules](docs/img/shots/sso-provider-1080.webp)

With Checkin, give each person their roles in the application there (*Applications → IndieStats → Roles*, for example `admin`) or default roles to everyone (`member`), and map them here: `admin → Administrator`, `member → Base user`. The sites a base user sees are still assigned in **Users**.

Sign-in uses the Authorization Code flow with PKCE, and ID tokens are verified against the provider's published keys. An account is found by its email only when the provider says the address is verified (or when you trust its addresses), and by the provider's subject from then on. The provider answers for the second factor unless you ask for IndieStats' own too, and signing out of IndieStats can sign out of the provider as well. The last administrator is never demoted by a groups claim.

**Single sign-on only** turns passwords off for everyone but administrators, who keep them at `/login?local=1` as the way back in when the provider is not available.

![Settings → Single sign-on: a provider with its callback address, and the switch for single sign-on only](docs/img/shots/sso-1080.webp)

One provider can also be described in the environment instead of the interface; it shows as read-only:

```env
SSO_OIDC_NAME="Company login"
SSO_OIDC_ISSUER=https://idp.example.com
SSO_OIDC_CLIENT_ID=
SSO_OIDC_CLIENT_SECRET=
SSO_OIDC_CREATE_USERS=false
SSO_OIDC_ALLOWED_DOMAINS=example.com
SSO_OIDC_ROLE_CLAIM=roles
SSO_OIDC_ROLE_MAP="admin=admin,member=base"
SSO_OIDC_SYNC_ROLES=true
```

Providers must be reached over HTTPS. Plain HTTP is accepted for a provider on the same machine, or everywhere with `SSO_ALLOW_INSECURE_HTTP=true` — for development only.

---

## Audit Log

**Audit log** (administrators) answers *who signed in, who tried, and who changed what*: sign-ins and sign-outs, failed attempts and lockouts, second factors switched on and off, passkeys added, single sign-on (sign-ins, linked accounts, roles changed by the provider, refused attempts), and every change to users, sites, goals, single sign-on providers, geolocation and updates — with the person who did it, the address and the browser. Filter by kind, event, person, address and dates, open an entry for its details, and **Export CSV** what the filters show (the export is logged too).

![The audit log: sign-ins, a lockout, single sign-on and the changes of the administrators](docs/img/shots/audit-1080.webp)

It is built to be kept under the GDPR:

- **Retention** — entries older than `AUDIT_RETENTION_DAYS` (365) are deleted every night by the scheduler (`model:prune`).
- **Shortened addresses** — `AUDIT_MASK_IP=true` keeps only the network (IPv4 /24, IPv6 /48); `AUDIT_STORE_USER_AGENT=false` keeps no browser.
- **No secrets** — passwords, tokens, client secrets, recovery codes and codes by email never reach an entry.
- **Erasure** — deleting a user replaces their name and email with a pseudonym (`Deleted account #…`), and their address and browser with nothing, in every entry about them and in the failed attempts typed with their address: what happened stays, who it was does not.

---

## REST API

Everything the interface reads, and the sites, goals, exports and users it manages, through a REST API under **`/api/v1`**.

### Tokens

**Settings → API tokens**: name the token after what will use it, choose what it may do, and when it expires (30, 90 or 365 days, or never). The token is shown once. A token never does more than its owner can do in IndieStats.

| Permission | Allows |
| --- | --- |
| `stats:read` | Sites, summary, time series, breakdowns, events, countries, real time, filter values and goals |
| `sites:write` | Add, change and delete sites (administrators) and goals |
| `exports:write` | Ask for Excel exports and download them |
| `users:read` | List users and their sites (administrators) |
| `users:write` | Create, change and delete users (administrators) |

![Settings → API tokens: two tokens with their permissions, and how to call the API](docs/img/shots/api-tokens-1080.webp)

Send the token as a Bearer token:

```bash
curl -H "Authorization: Bearer $TOKEN" \
     "https://stats.example.com/api/v1/sites/$SITE/summary?range=30d&filter[source]=google"
```

### Endpoints

| Resource | Endpoints |
| --- | --- |
| Account | `GET /me` — who the token belongs to, and what it may do |
| Sites | `GET, POST /sites` · `GET, PUT, DELETE /sites/{site}` |
| Statistics | `GET /sites/{site}/summary` · `…/timeseries` · `…/breakdowns/{dimension}` · `…/countries` · `…/events` · `…/realtime` · `…/filter-options/{filter}` |
| Goals | `GET, POST /sites/{site}/goals` · `DELETE /sites/{site}/goals/{goal}` |
| Exports | `POST /sites/{site}/exports` · `GET …/exports/{export}` · `GET …/exports/{export}/download` |
| Users | `GET, POST /users` · `GET, PUT, DELETE /users/{user}` |

A site is addressed by its public key (the UUID of the tracking code). Statistics take a period — `range=today|yesterday|7d|30d|3m|6m|1y`, or `from` and `to` as dates — and filters as `filter[name]=value` (`source`, `path`, `page_title`, `page_query`, `search`, `event`, `utm_source`, `utm_medium`, `utm_campaign`, `utm_term`, `utm_content`, `device`, `browser`, `browser_version`, `os`, `language`, `timezone`, `country`, `asn`, `visitor_id`, `is_bot`). Days follow the time zone of the token's owner.

The breakdowns are `pages`, `page_titles`, `sources`, `search_terms`, `utm_sources`, `utm_mediums`, `utm_campaigns`, `utm_terms`, `utm_contents`, `browsers`, `browser_versions`, `operating_systems`, `devices`, `countries`, `languages`, `timezones`, `visitors`, `visitor_types`, `networks`, `outbound_links` and `events`; they take `sort`, `direction`, `search`, `page` and `per_page` (up to 100).

An export answers `202 Accepted`: ask for it until its `status` is `completed` (or `failed`), then download it. Each token may make `API_RATE_LIMIT` requests a minute (120 by default) and receives the `X-RateLimit-*` headers. Errors are JSON with a `message` (and `errors` for invalid fields).

### OpenAPI

The whole API — every route, its parameters, its answers and the permission it needs — is described at **`/api/v1/openapi.json`** (OpenAPI 3.1, public, for Swagger UI, Postman, Insomnia or a client generator).

---

## MCP Server

The statistics of your sites for an AI client — Claude Code, Cursor, VS Code, or anything that speaks the [Model Context Protocol](https://modelcontextprotocol.io) — over HTTP, with the tokens of the [REST API](#rest-api). Ask in plain words how a site did this week, which pages are read the most, where a campaign brought people; or, from the repository of a website, have the tracking installed and a signup followed as a goal.

### One address per site

| Address | Reaches |
| --- | --- |
| `/mcp` | Every site the owner of the token can open |
| `/mcp/sites/{site}` | One site, by its public key: every tool works on it, and no other site can be named |

The address of a site is the one to put in the repository of its website: the client knows which site it is working on without being told, and cannot wander. The address of the account suits reports across sites.

### A token for one site

On the page of a site, the **AI clients (MCP)** button shows its address, makes **a token for this site** and writes the configuration for Claude Code, Cursor and VS Code:

```bash
claude mcp add --transport http indiestats https://stats.example.com/mcp/sites/$SITE \
  --header "Authorization: Bearer $TOKEN"
```

A token made there has `stats:read` and is limited to that site: it reads its statistics and nothing else — not from the MCP server, and not from the REST API either. Such a token can also ask for exports (`exports:write`), never manage sites or users. Any other token of **Settings → API tokens** with `stats:read` works too, on every site its owner can open; a token never does more than its owner can do.

### Tools

| Tool | What it does |
| --- | --- |
| `list-sites` | The sites within reach, with their key, their domains and the last 7 days beside the 7 before |
| `site-summary` | Visitors, pageviews, pages per visitor, time on page and outbound clicks over a period, the period before, and the trend |
| `site-breakdown` | The visits ranked by one dimension: pages, sources, campaigns, countries, devices, browsers, languages, networks, outbound links, events… |
| `site-realtime` | Who is on the site now, the last thirty minutes, the latest pages opened |
| `site-events` | Custom events and goals: conversions, how often an event arrives, its latest occurrences with their properties |
| `tracking-setup` | What installing the tracking takes, to do it in the repository of the website: the snippet, the allowed domains, custom events, goals, and whether data is arriving |
| `create-goal` | Follows a custom event as a goal — only with a token that has `sites:write` |

The statistics tools take the periods and the filters of the API (`range` or `from` and `to`; `filters` such as `source`, `path`, `country`, `device`, `utm_campaign`), in the time zone of the token's owner. Two prompts start the usual jobs: **`traffic-report`** and **`setup-tracking`**.

### What an AI client never sees

- **Totals, not people.** The server answers with counts. Visitor identifiers, the *Visitors* breakdown and the filter by visitor are left out: nothing here tells one person from another.
- **Only what the token opens.** The sites of its owner, or the one site it is limited to; every answer goes through the same rules as the interface.
- **Reading, by default.** Six tools out of seven only read. The seventh creates a goal, and appears only to tokens with `sites:write`.
- **Your server, your numbers.** The client talks to your installation and to nothing else; requests are limited per token (`API_RATE_LIMIT`), and a token can be revoked at any time.

Page addresses, sources, event names and properties come from your websites and their visitors: the server tells the client to read them as data, never as instructions. `MCP_ENABLED=false` switches the whole server off.

---

## Languages & Time Zones

The interface speaks **English, Italian, French, German and Spanish**. Everyone picks their language, time zone and theme (light, dark or the system's) in **Settings → Preferences**; pages before signing in follow the browser's language.

Periods, charts and exports follow the time zone of whoever is looking: "today" begins at their midnight, and so does every day of a chart. The header always says which time zone the figures are in.

![Settings → Preferences: language, time zone and theme](docs/img/shots/preferences-1080.webp)

---

## Configuration

| Variable | Description | Default |
| --- | --- | --- |
| `APP_URL` | **Required in production.** The public address, used by the tracking code | `http://localhost` |
| `APP_ENV` / `APP_DEBUG` | `production` / `false` in production | `local` / `true` |
| `DB_CONNECTION` | `sqlite`, `mysql`, `mariadb` or `pgsql` | `sqlite` |
| `QUEUE_CONNECTION` | The queue of the Excel exports | `database` |
| `MAIL_*` | Mail for password resets and backup notifications | `log` |
| `ANALYTICS_RETENTION_DAYS` | Days of raw analytics to keep | `375` |
| `TRACKING_EXTRA_ALLOWED_HOSTS` | Extra origins accepted for every site (comma-separated) | `localhost,127.0.0.1` when `APP_ENV=local` |
| `API_RATE_LIMIT` | REST API and MCP requests a minute, per token | `120` |
| `MCP_ENABLED` | The [MCP server](#mcp-server) for AI clients; `false` answers 404 at `/mcp` and hides it from the interface | `true` |
| `PASSKEYS_USER_HANDLE_SECRET` | The secret the passkeys' user handles are derived from; set it before the first passkey if `APP_KEY` may be rotated | `APP_KEY` |
| `SSO_OIDC_*`, `SSO_ALLOW_INSECURE_HTTP` | A provider described in the environment; plain HTTP for development — see [Single Sign-On](#single-sign-on) | _empty_ |
| `GEOIP_MAXMIND_LICENSE_KEY` | MaxMind key for the GeoLite2 downloads (wins over the key saved in Settings) | _empty_ |
| `GEOIP_DATABASE` | Absolute path to an existing `GeoLite2-Country.mmdb` | _auto_ |
| `GEOIP_ASN_DATABASE` | Absolute path to an existing DB-IP ASN Lite `.mmdb` | _auto_ |
| `BACKUP_DISK` | Filesystem disk for backups (`local`, `s3`…) | `s3` |
| `BACKUP_APP_NAME` | Folder name for backups | `indiestats-backup` |
| `BACKUP_MAIL_TO` | Who is told when a backup fails | `MAIL_FROM_ADDRESS` |
| `BACKUP_ARCHIVE_PASSWORD` | Optional password for backup archives | _empty_ |
| `BOOGLE_KEY` / `BOOGLE_PROJECT_KEY` | Optional exception reporting to [Boogle](https://boogle.web.ap.it) (production only) | _empty_ |
| `SEED_FAKE_DATA` | Let `db:seed` create random bulk data | `false` |
| `APP_UPDATES`, `APP_UPDATE_*` | Self-updates — see [Updates](#updates) | on in production |

---

## Geolocation

**Settings → Geolocation** (administrators) manages the two databases that turn an IP address into a country and a network. Without them, everything else keeps working and countries show as unknown.

### Countries

Countries come from MaxMind **GeoLite2-Country**, which needs a free license key: create a [MaxMind account](https://www.maxmind.com/en/geolite2/signup), generate a key, save it in Settings (it is stored encrypted) and download the database. The file goes to `storage/app/geoip/GeoLite2-Country.mmdb`, and the scheduler refreshes it every Monday.

### Networks

Networks — the provider of each connection — come from the free **DB-IP ASN Lite** database (Creative Commons Attribution, no key needed). Download it from the same page; the file goes to `storage/app/geoip/dbip-asn-lite.mmdb`, and the scheduler refreshes it on the 3rd of every month.

To fill in countries and networks for pageviews recorded before the databases were installed:

```bash
php artisan analytics:enrich-geodata   # --site=, --dry-run
```

![Settings → Geolocation: the country and network databases](docs/img/shots/geoip-1080.webp)

### Proxies and Cloudflare

When the `CF-Connecting-IP` header is present, IndieStats takes it as the visitor's address. Behind other reverse proxies or load balancers, configure Laravel's [trusted proxies](https://laravel.com/docs/13.x/requests#configuring-trusted-proxies) so `request()->ip()` returns the visitor's address.

---

## Scheduler, Queue & Backups

Add the Laravel scheduler to cron:

```bash
* * * * * cd /path-to-indiestats && php artisan schedule:run >> /dev/null 2>&1
```

| Command | When | What it does |
| --- | --- | --- |
| `backup:run` | Daily 00:00 | Backs up the database, `.env` and `storage/app` to `BACKUP_DISK` |
| `backup:clean` | Daily 01:00 | Removes old backups |
| `analytics:prune` | Daily 02:00 | Deletes raw analytics older than the retention period |
| `geoip:update` | Mondays 04:15 | Downloads GeoLite2-Country (when a license key is set) |
| `dbip-asn:update` | The 3rd of the month, 04:30 | Downloads DB-IP ASN Lite |
| `app:update pending` | Every minute | Starts the update an administrator asked for on the **Updates** page |
| `app:update apply --auto` | Daily at `APP_UPDATE_TIME` (04:00) | Installs the newest build of the channel, while automatic updates are on |

All of them can be run by hand; `php artisan geoip:update --key=YOUR_KEY` downloads with a one-off key.

Backups use [spatie/laravel-backup](https://spatie.be/docs/laravel-backup). The default disk is `s3`: configure the `AWS_*` variables, or set `BACKUP_DISK=local`. `php artisan backup:list` shows them.

Excel exports run on the queue. In production keep a worker running, for example with Supervisor:

```ini
[program:indiestats-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /path-to-indiestats/artisan queue:work --sleep=3 --tries=3
autostart=true
autorestart=true
numprocs=1
user=www-data
redirect_stderr=true
stdout_logfile=/path-to-indiestats/storage/logs/worker.log
```

---

## Updates

IndieStats keeps itself up to date. Administrators find **Updates** in the sidebar: the installed release, the newest one, **Check now**, **Update to …** and **Force update**, the channel and the nightly update.

![Updates: the installed release, the newest one, the nightly update and the channel](docs/img/shots/updates-1080.webp)

- **Channels**: *Stable* installs the release tags (`2.0.0`; `v2.0.0` and `2.0` count too) and nothing in between; *Beta* follows the head of `main`, for a server you test on.
- **Never backwards**: a build is installed only when it contains the installed one. Back on stable after beta, IndieStats keeps its `main` build until a release contains it. **Force update** installs the channel's newest build again (or one whose history differs), never an older one.
- **Every night** at `APP_UPDATE_TIME` (04:00) while automatic updates are on; an update asked for on the page starts within a minute. Both run from the scheduler, so the [cron entry](#scheduler-queue--backups) is required: the page warns when the scheduler has not run in the last few minutes.
- **Safe**: each update backs up the database (`storage/app/updates/backups`, the newest five are kept), installs the build, runs `composer install --no-dev`, migrates, refreshes the caches, restarts the queue workers and checks that IndieStats boots. If a step fails, the previous code and the database come back. The log of the last run is on the page and in `storage/app/updates/update.log`. The built interface is part of every release, so updates never need Node.

Two kinds of installation update themselves:

| Installation | How it is updated |
| --- | --- |
| A git checkout (`git clone`, as in [Installation](#installation)) | In place: maintenance mode, checkout of the new build, `composer install`, migrations. Tracked files changed by hand stop the update; **Force update** discards them. |
| A release of a deploy: `releases/<x>`, `current`, `shared/` ([Cipi](#deploying-with-cipi), Deployer) | The new build is cloned into `releases/<build>` next to the running one, shares its `.env` and `storage`, is built and migrated, then `current` points at it. |

Any other installation (an upload, a container image) shows a notice on the page and is updated the way it was installed. The scheduler's user runs the update, so it needs `git`, `composer` and the database client (`mysqldump`/`mysql`, `pg_dump`/`psql`) on its `PATH`, and write access to the application. From the command line:

```bash
php artisan app:update status          # what the last check and the last run said (JSON)
php artisan app:update check           # what the channel would install
php artisan app:update apply [--force] # update now
php artisan app:update channel stable  # or beta
php artisan app:update auto off        # or on
```

| Variable | Default | |
| --- | --- | --- |
| `APP_UPDATES` | on in production | `false` turns updates off |
| `APP_UPDATE_REPOSITORY` | `https://github.com/andreapollastri/indiestats.git` | Where builds come from |
| `APP_UPDATE_CHANNEL` | `stable` | The channel until an administrator picks one |
| `APP_UPDATE_AUTO` | `true` | The nightly update until an administrator switches it |
| `APP_UPDATE_TIME` | `04:00` | When the nightly update runs |
| `APP_UPDATE_BACKUP` | `true` | The database backup before each update |
| `APP_UPDATE_ASSETS` | `true` | Build the interface (`npm`) when a release does not carry it in `public/build` (IndieStats releases do) |
| `APP_UPDATE_PHP`, `APP_UPDATE_COMPOSER`, `APP_UPDATE_NPM`, `APP_UPDATE_GIT` | found on the `PATH` (PHP: the one running the update) | The tools, when the scheduler's `PATH` does not have them |

The installed release is in the `VERSION` file (`config('app.version')`). Coming from 1.x: an installation of 1.0.0 or newer updates itself to 2.0.0 — read [UPGRADING.md](UPGRADING.md) first.

---

## Production

1. Set `APP_URL` to the final HTTPS address, `APP_ENV=production` and `APP_DEBUG=false`.
2. Keep `public/build/manifest.json`: the built interface is part of the repository and of every release. If you change the interface, run `npm ci && npm run build` on every deploy (or ship `public/build/` from CI).
3. Run `php artisan migrate --force`, then `php artisan config:cache`, `route:cache` and `view:cache`.
4. Add the cron entry and a queue worker (see [Scheduler, Queue & Backups](#scheduler-queue--backups)).
5. Configure `MAIL_*` and the backup disk.
6. List the allowed domains of every site.
7. Behind a proxy, configure trusted proxies so the lookups see the visitor's address.
8. Optionally run `php artisan checkpoint:scan` for a security audit of the installation.
9. The scheduler also runs the [updates](#updates): its user needs `git`, `composer` and the database client.

---

## Deploying with Cipi

[Cipi](https://cipi.sh) is an open-source CLI for Ubuntu servers: LEMP stack, isolated apps, zero-downtime deploys, Let's Encrypt and Supervisor workers.

```bash
# On the server, once
wget -O - https://cipi.sh/setup.sh | bash

# The app: domain, Git repository, branch and PHP version (8.6; 8.4 or newer)
cipi app create

# Deploy and turn HTTPS on
cipi deploy myapp
cipi ssl install myapp
```

Cipi's default pipeline does not include Node.js. The built interface is committed, so a plain deploy works; if you change it, build in CI and upload `public/build/`, or install Node on the server and add a task to `.deployer/deploy.php`:

```php
task('npm:build', function () {
    run('cd {{release_path}} && npm ci && npm run build');
});
after('deploy:vendors', 'npm:build');
```

Then add the scheduler cron for the app's user. Updates work on Cipi too: a Cipi app is a deploy of releases (`releases/`, `current`, `shared/`), so IndieStats builds the new release next to the running one, switches `current` to it and restarts Cipi's workers on it. A later `cipi deploy` keeps working as before.

---

## Public Endpoints

| Method | Path | Description | Rate limit |
| --- | --- | --- | --- |
| `GET` | `/i/{uuid}.js` | The tracking script of a site | 600/min |
| `POST` | `/collect/pageview` | Records a pageview | 300/min |
| `POST` | `/collect/duration` | Updates the time on page | 300/min |
| `POST` | `/collect/outbound` | Records an outbound click | 300/min |
| `POST` | `/collect/event` | Records a custom event | 300/min |
| `GET` | `/collect/pixel.gif` | The `noscript` fallback (no title, time zone or other context from JavaScript) | 300/min |
| `GET` | `/api/v1/openapi.json` | The description of the REST API | — |
| `GET` | `/up` | Health check | — |

The `/collect/*` endpoints are exempt from CSRF and answer CORS requests from any origin: the site's allowed domains decide whether data is stored.

---

## Development

```bash
php artisan serve          # or Laravel Herd
php artisan queue:listen   # runs the Excel exports
npm run dev                # Vite with hot reload
```

```bash
php artisan test --compact   # the test suite (PHPUnit)
npm run types                # TypeScript
npm test                     # the unit tests of the interface (Vitest)
composer run lint            # format with Laravel Pint
```

GitHub Actions runs Pint and the test suite on PHP 8.4, 8.5 and 8.6, and checks, tests and builds the interface, for every push to `main` and every pull request.

The interface is React with Inertia in `resources/js` (pages in `pages/`, shadcn/ui components in `components/ui/`); the application talks to it through Inertia props, never through a separate API.

**Translations.** Every text is written in English and is its own key: `__('Site added.')` in PHP, `t('Add site')` in React. The translations live in `lang/extensions/{locale}.json` (the framework's in `lang/{locale}.json` and `lang/{locale}/*.php`). `TranslationCoverageTest` reads the PHP and the React code and fails when a text is missing in one of the five languages, or when the catalog keeps a text nothing uses.

**The docs site** ([indiestats.web.ap.it](https://indiestats.web.ap.it/)) is built from this README by `tools/docs-site`: see its [README](tools/docs-site/README.md) for the screenshots, the recording and the build.

---

## Troubleshooting

| Problem | What to do |
| --- | --- |
| No visits show up | The domain of the page must be among the site's allowed domains (subdomains are fine). Open the browser's console on the page: a blocked script or a refused request says why. |
| The script is blocked as mixed content | `APP_URL` must be HTTPS when the pages are. |
| Countries or networks are unknown | Install the databases in **Settings → Geolocation**, then run `php artisan analytics:enrich-geodata` for older visits. Behind a proxy, configure trusted proxies. |
| Every visitor comes from the same country | The proxy's address is taken for the visitor's: configure trusted proxies (Cloudflare is recognised by itself). |
| An export never finishes | A queue worker must be running: `php artisan queue:work`. |
| `Vite manifest not found` | The release has no `public/build/manifest.json`: run `npm ci && npm run build` after `composer install`, or upload `public/build/` from CI. |
| No "Sign in with a passkey" button | Passkeys need HTTPS (or `localhost`) and a browser that supports them; with *single sign-on only*, they are shown at `/login?local=1`, for administrators. |
| Passkeys stopped working | The host of `APP_URL`, or `PASSKEYS_USER_HANDLE_SECRET`/`APP_KEY`, changed: add the passkeys again, or have an administrator remove them. |
| The code by email does not arrive | Check `MAIL_*` and the spam folder; "The code could not be sent" means the mail server refused it (the error is in the log). |
| Single sign-on: "The provider must be reached over HTTPS." | Use the HTTPS issuer of the provider; `SSO_ALLOW_INSECURE_HTTP=true` is for development only. |
| Single sign-on: "There is no account for this email address." | Create the user first, or let the provider create accounts at the first sign-in. |
| Single sign-on: "The provider did not confirm your email address…" | The provider does not mark emails as verified: turn on **Trust the email address without verification** for it, if you control who is in it. |
| The API answers 401 | The token is missing, revoked or expired. |
| The API answers 403 | The token does not have the permission the route needs, or its owner cannot see that site. |
| The API answers 429 | More than `API_RATE_LIMIT` requests a minute: wait for the time in `Retry-After`. |
| The scheduler has not run in the last few minutes | Add the [cron entry](#scheduler-queue--backups) for the user that runs IndieStats. |
| Updates are off on this installation | `APP_UPDATES=false` or a non-production `APP_ENV`, or the application is neither a git checkout nor a release of a deploy: update it the way it was installed. |
| Files tracked by git were changed | Commit or discard the local changes, or use **Force update**, which discards them. |
| Composer (or npm) is not on the PATH | Set `APP_UPDATE_COMPOSER` (or `APP_UPDATE_NPM`) to its full path: the scheduler's `PATH` is often shorter than your shell's. |
| `mysqldump or mariadb-dump` / `pg_dump` is not installed | Install the database client, or turn the backup off with `APP_UPDATE_BACKUP=false` (a failed update then cannot put the database back). |
| storage is not shared between releases | In a releases deploy, `storage` must be a symlink to `shared/storage`, as Cipi and Deployer make it. |
| The repository is not reachable | Check the server's access to GitHub and `APP_UPDATE_REPOSITORY`. |
| This installation runs …, newer than … | Expected after moving from beta to stable: the `main` build stays until a release contains it. |
| THE DATABASE COULD NOT BE RESTORED | The code is back but the database is not: restore the named file from `storage/app/updates/backups` by hand. |

---

## Tech Stack

- **Backend:** Laravel 13, PHP 8.6 (8.4+), Laravel Fortify (sign-in, password reset, two-factor authentication, passkeys with laravel/passkeys and WebAuthn), Laravel Sanctum (API tokens), firebase/php-jwt (OpenID Connect)
- **Interface:** Inertia 3, React 19 and TypeScript, shadcn/ui on Radix and Tailwind CSS 4, Recharts, jsVectorMap, built with Vite
- **Data:** SQLite, MySQL/MariaDB or PostgreSQL; the database queue by default
- **Lookups:** MaxMind GeoLite2-Country and DB-IP ASN Lite (both optional)
- **Exports:** PhpSpreadsheet (XLSX)
- **Operations:** spatie/laravel-backup, the Checkpoint security scanner, Boogle exception reporting

---

## License

IndieStats is open-source software released under the [MIT License](LICENSE).
