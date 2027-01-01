# Changelog

Notable changes to IndieStats. Dates are in YYYY-MM-DD format.

## 2.2.1 — 2027-01-01

**Security**: the packages IndieStats is built on, without the vulnerabilities published for them. Update as soon as you can.

### Security

- **Laravel 13.50**, Fortify 1.45, Guzzle 7.19, `league/commonmark` 2.13, Carbon 3.17, `nette/utils` 4.1.7, `egulias/email-validator` 4.0.7 and the Symfony components on their latest patch.
- What reads passkeys: `spomky-labs/cbor-php` 3.5.2 and `spomky-labs/pki-framework` 1.7.
- `composer audit` finds nothing any more. Nothing changes in how IndieStats works, and there is nothing to do but update.

### PHP 8.6

- IndieStats runs on PHP 8.6, the one the documentation now suggests. 8.4 or newer still works, so an update never stops on the PHP you have. The tests run on 8.4, 8.5 and 8.6.

## 2.2.0 — 2026-12-13

**MCP server** for AI clients: the statistics of your sites over the Model Context Protocol, with the tokens of the REST API.

### Added

- **MCP server** at `/mcp` (every site the token's owner can open) and `/mcp/sites/{site}` (one site, by its public key, to put straight in the repository of its website).
- On the page of a site, the **AI clients (MCP)** button shows its address, makes a token limited to that site and writes the configuration for Claude Code, Cursor and VS Code.
- Tools: `list-sites`, `site-summary`, `site-breakdown`, `site-realtime`, `site-events`, `tracking-setup`, `create-goal` (the only one that writes, and only with `sites:write`). Two prompts, `traffic-report` and `setup-tracking`.
- A token never sees more than its owner can: totals, never visitor identifiers; only the sites it opens; reading by default. `MCP_ENABLED=false` switches the server off.

## 2.1.0 — 2026-12-05

Passkeys as a second factor, an audit log, roles from the provider in `.env`, and the sign-in page every product of the family shares. One new migration.

### Added

- **Passkeys as a second factor.** After the password, a passkey or security key of the same account counts too, beside the authenticator app (and its recovery codes) and codes by email.
- **Audit log** for administrators: sign-ins, failures, lockouts, second factors, single sign-on and the changes people make, with filters and CSV export.
- **GDPR**: entries are kept `AUDIT_RETENTION_DAYS` (365) and pruned every night, addresses can be shortened (`AUDIT_MASK_IP`), no secrets are written, and deleted accounts keep their history under a pseudonym.
- **Roles from the provider in the environment**: `SSO_OIDC_ROLE_CLAIM`, `SSO_OIDC_ROLE_MAP` (`value=role,…`, `admin` or `base`) and `SSO_OIDC_SYNC_ROLES`, for the provider described in `.env`, like the one set up in the interface.
- **Single sign-on**: a Checkin preset (with its roles claim), Zitadel, role claims nested in objects, and its events in the audit log.

### Changed

- **The sign-in page of the family.** The sign-in, the second factor, the code by email, the password reset and the confirmation share one full-screen layout with the other products: the form on one side and, from 1024px, a dark panel in IndieStats' teal with the motto *Visits, not visitors.* It fits the window at any size — a 13" laptop included — and keeps still when the system asks for reduced motion. In every language of the interface.
- The default role of a provider shows *Base user* when it is set to `base` explicitly.

### Docs

- Single sign-on: how the roles claim and its rules choose administrators and base users, with Checkin as the example; a page for the audit log and its GDPR rules; new screenshots and a new clip in the tour; the family of products in the footer.

## 2.0.1 — 2026-12-04

Every dependency brought up to date. Nothing changes for the sites you measure, and there are no new migrations. `composer audit` and `npm audit` report no advisories.

### Changed

- **Laravel 13.45.0** (from 13.44.1), and every PHP dependency at its latest release within the versions the others accept — among them `spatie/laravel-backup` 10.5.1, `phpoffice/phpspreadsheet` 5.12.0 (with the new `phpoffice/wmf`), `aws/aws-sdk-php` 3.411.1, `geoip2/geoip2` 3.5.0 with `maxmind-db/reader` 1.15.0, `web-auth/webauthn-lib` 5.3.18, `laravel/tinker` 3.2.0, `andreapollastri/checkpoint` 1.3.0 and `andreapollastri/boogle-client` 1.1.0, and every Symfony component on 8.2.
- **PHPUnit 13.5** (from 12.5) for the tests, with Laravel Boost 2.11.1, Pint 1.32.3, Pail 1.3.0, Sail 1.71.0 and Collision 8.9.6. The 400 tests run unchanged.
- **react-day-picker 10** under the calendar of the period picker. Version 10 drops the `table` class name, which version 9 already ignored: the calendar looks and works as before. The other npm packages were already at their latest versions.
- **Continuous integration** on `actions/checkout` and `actions/setup-node` v7; the interface is checked and built on Node.js 26, the current LTS.
- **Requirements**: Node.js 22 or newer to build the interface. Node.js 20 is no longer supported upstream.

### Held back

- **Guzzle 8**: Laravel accepts it, but `andreapollastri/boogle-client` 1.1.0 still requires Guzzle 7, which stays on 7.17.
- **Mobile Detect 4**: `jenssegers/agent` 2.6 requires Mobile Detect 2.
- **`laravel-lang/config` 2**: the other `laravel-lang` packages still require version 1 (development only).
- **`@types/node` 22**: the types follow the oldest Node.js the interface builds on.

## 2.0.0 — 2026-12-04

A new interface, more second factors, single sign-on and a REST API. Sites, their tracking code and the data they collected stay as they are; see [UPGRADING.md](UPGRADING.md).

### Interface

- **Written again on shadcn/ui**, with React, Inertia and Tailwind CSS 4: light, dark or the system's theme, a sidebar with your sites, and a layout that works on a phone.
- **⌘K** opens a command palette: any site, any page, a new site, the theme.
- **Periods**: *Yesterday* and any two days on a calendar (up to two years) join the presets; today and yesterday are shown hour by hour.
- **Every figure against the period before**: visitors, pageviews, time on page, pages per visitor, outbound clicks and outbound rate, with the change in percent.
- **Filters** in a menu grouped by kind, with the values found in your data and a search; active filters are chips above the figures, and a click on a row of any table filters by it. The period, the filters and the tab are in the address.
- **Dashboard** with the period's figures of all sites, who is online, a trend per site and the latest pageviews.
- **Tables** sorted, searched and paginated on the server, with bars that show each value's share.
- **Real time** refreshed every ten seconds; the world map follows the theme.
- **Settings** split into Preferences, Account, Security and API tokens, plus Geolocation and Single sign-on for administrators. Security asks for the password once more.
- **Error pages** for server errors (500) and maintenance (503), next to 403, 404 and 429.
- Numbers are grouped in every language (2,701 — not 2701 — in Italian and Spanish too).

### Added

- **Second factors to choose from**, in **Settings → Security**: the **authenticator app** (QR code, recovery codes) as before, **passkeys** — fingerprint, face or security key, signing in without the password and the code, and confirming the password — and **codes by email**, switched on with a first code to prove the mailbox. Whoever has the app and the email gets the app first and the email as the way in without the phone. Administrators can remove the second factors of somebody who lost them, from **Users**, where each person's factors are shown. Fortify 1.44 with `laravel/passkeys`; `PASSKEYS_USER_HANDLE_SECRET` optional.
- **Single sign-on** with any OpenID Connect provider, from **Settings → Single sign-on** or the environment (`SSO_OIDC_*`): presets for Microsoft Entra ID, Google, Okta, Keycloak, Authentik, Pocket ID, Zitadel and Checkin; Authorization Code with PKCE and verified ID tokens; accounts created at the first sign-in if you want, limited to email domains, with a role read from a groups claim; *single sign-on only* for everyone but administrators; sign-out at the provider.
- **REST API** under `/api/v1`, with personal tokens (Laravel Sanctum) that carry only the permissions they are given — `stats:read`, `sites:write`, `exports:write`, `users:read`, `users:write` — and an expiry: sites, summary, time series, 21 breakdowns, countries, events, real time, filter values, goals, Excel exports and users. Described with OpenAPI 3.1 at `/api/v1/openapi.json`; `API_RATE_LIMIT` requests a minute per token.
- **The docs site** [indiestats.web.ap.it](https://indiestats.web.ap.it/), built from this README by `tools/docs-site`, with screenshots of the real screens, clips over them and a recording.
- Tests for the REST API, the API tokens page, single sign-on against a fake OpenID Connect provider, passkeys and codes by email, the error pages and the translations of the React interface.

### Changed

- Every translation key is now its English text, in PHP and in React; the five catalogs were rebuilt and hold only texts in use.
- The UTM tab is called **Campaigns** and the Visitor tab **Visitors**.
- New dependencies: `laravel/sanctum`, `inertiajs/inertia-laravel` and `firebase/php-jwt`, and `laravel/fortify` 1.44 with `laravel/passkeys`; React, Radix UI, Recharts, Tailwind CSS and `@laravel/passkeys` on the interface side. Bootstrap, jQuery, DataTables, Tom Select, Chart.js and Font Awesome are gone.

## 1.0.1 — 2026-10-15

### Documentation

- Updates documented on the website and in the README: channels, what an update does, installations, settings, command line, upgrading from before 1.0.0, troubleshooting.

## 1.0.0 — 2026-10-14

The first versioned release. The installed version is in the `VERSION` file; releases are tagged `MAJOR.MINOR.PATCH`.

### Security

- Updated `laravel/framework` to 13.35.0 (GHSA-jh5r-qr3c-85q8, XSS in the debug page) and `league/commonmark` to 2.10.3 (GHSA-97jj-33gv-5xf9 and GHSA-3q6v-r5mr-hxv8). `composer audit` reports no advisories.

### Fixed

- **Timezones in analytics.** Range boundaries were compared with UTC timestamps without conversion, so for a user in Europe/Rome "today" started at 02:00 and daily charts were shifted. Ranges and daily buckets now follow each user's timezone.
- **Referrer sources.** Sources were matched by substring: `reddit.com`, `microsoft.com`, `dropbox.com` and `netflix.com` were counted as `twitter`, and lookalike domains such as `notgoogle.com` as `google`. Sources are now matched on whole domain labels.
- **Internal navigation as a source.** Pageviews sent `document.referrer`, so a site's own domain became one of its top sources. Pageviews now carry the session's entry referrer, like events and outbound clicks already did. Data recorded earlier keeps its original values.
- **Localization.** Average time on page was always shown in Italian, and the pages-per-visitor and outbound-rate ratios used Italian decimal separators in every language. Several messages (site and goal deletion, 2FA setup cancellation, allowed-domain validation, ASN scheduler hint) and the 429 error page in German, French and Spanish were untranslated, user management fell back to English in those languages, and code examples on the Events tab and in the snippet panel used Italian identifiers.
- **Users page.** Last login was shown in each listed user's timezone instead of the viewer's.
- **Two-factor setup.** Confirming the password on the Account page redirected to the dashboard instead of returning to the 2FA setup.
- **Crawlers** were stored with the browser name `Mozilla`; they now keep the crawler name (for example `Googlebot`).
- **Sidebar.** The collapse button had no icon or styling.
- **Backups.** Failure notifications defaulted to `admin@newsletter.test` and "Newsletter Backup", and `backup:monitor` checked a different backup name and disk than `backup:run` wrote to.

### Added

- **Updates.** IndieStats updates itself from the new **Updates** page (admins only) or with `php artisan app:update`: stable releases or the `main` branch (beta), nightly or on demand, never to an older build, with a database backup and automatic rollback. Works on git checkouts and on Cipi/Deployer releases; see [Updates](README.md#updates).
- `DemoDataSeeder`: five realistic demo sites with a year of traffic (about 230,000 pageviews), campaigns, traffic spikes, goals and funnels, crawlers, a team with roles and live activity. `DemoLiveTrafficSeeder` refreshes the real-time views.
- GitHub Actions workflow running Pint and the test suite on PHP 8.4 and 8.5.
- Tests for the tracker script, referrer classification, timezone-aware ranges, decimal formatting, the demo seeders and translation coverage across all five languages.
- New README with a full tour of the app, and new screenshots for the README and the website.

### Changed

- The minimum PHP version is now 8.4, which the locked dependencies (Symfony 8) already required.
- `composer.json` now describes IndieStats instead of the Laravel starter kit.
- The test suite runs without a `.env` file.
- The Vite dependency cache (`.vite/`) is no longer tracked by Git.

## 2026-06-25

### Analytics and interface

- Site analytics split into dedicated tabs: Summary, Real-time, Content, Traffic, UTM, Technology, Geography, Visitor and Events (replacing the single "Detail" view).
- Real-time tab with active visitors, pageviews in the last five minutes, a 30-minute chart and a live activity feed. Real-time counts on the dashboard site cards respect active filters.
- Geography tab with a choropleth country map and the country table.
- Visitor tab with visitor IDs and visitor type (human or bot).
- Technology tab with browser language, timezone, browser version, browser, OS, device and network (ASN).
- Top pages and top sources on the Summary tab.
- Filters apply everywhere: summary metrics, charts, real-time, every table (including AJAX requests) and Excel export.

### Filters

New searchable filters with options loaded from your data: source, search term, page, page title, query string, the five UTM tags, event, device, browser, browser version, OS, browser language, timezone, visitor, visitor type, country and network (ASN). Google Ads (`gclid`), Facebook (`fbclid`) and Microsoft Ads (`msclkid`) click IDs were removed from tracking and filters.

### Tracking and enrichment

- Session ID generated per tab in `sessionStorage` and stored with each pageview.
- New visitor context fields: page title, page query, browser language, timezone, search query and bot flag.
- ASN lookup with DB-IP ASN Lite, with an admin download in Settings and a monthly scheduled update.
- `CF-Connecting-IP` is used as the client IP behind Cloudflare.

### Export and localization

- Excel export includes visitor and visitor type sheets; sheet titles and headers follow the exporting user's language.
- More than 40 missing interface strings added in Italian, English, German, French and Spanish.
- Country names in tables and exports follow the user's language.

### Other

- Email verification is no longer required; mail is still used for password reset.
- `DatabaseSeeder` creates an admin demo user (`admin@users.test` / `password`); random sample data with `SEED_FAKE_DATA=true`.
- Branded error pages for HTTP 403, 404 and 429.
