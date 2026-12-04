# Upgrading to IndieStats 2

IndieStats 2.0.0 brings a new interface, passkeys and codes by email next to the authenticator app, single sign-on and a REST API. Your sites, their tracking code, the data they collected, goals, users, passwords and two-factor authentication all stay as they are: nothing has to change on the sites you measure.

## How to upgrade

An installation of **1.0.0 or newer** updates itself: on the **Updates** page, **Check now** and then **Update to 2.0.0**, or wait for the nightly update if it is on. The update backs up the database first and puts everything back if a step fails.

By hand, in a git checkout:

```bash
php artisan down
git fetch --tags && git checkout 2.0.0
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan optimize
php artisan queue:restart
php artisan up
```

With Cipi or Deployer, deploy the new release as usual. The built interface is part of the release (`public/build`): no Node.js is needed on the server.

An installation older than 1.0.0 has no updater: bring it to 2.0.0 by hand as above, once.

## What the upgrade does

- **Three migrations**, nothing removed: the tables `personal_access_tokens` (API tokens), `sso_providers` and `sso_identities` (single sign-on) and `passkeys`, and two columns, `app_settings.sso_only` and `users.email_two_factor_at` (codes by email). The analytics tables are not touched.
- **A new interface**: React with Inertia and shadcn/ui, light and dark. The Blade views, Bootstrap, jQuery, DataTables and Chart.js are gone.
- **New dependencies**: `laravel/sanctum` (API tokens), `inertiajs/inertia-laravel`, `firebase/php-jwt` (single sign-on); `laravel/fortify` goes to 1.44, which brings `laravel/passkeys` (WebAuthn).

## What changes for people

- **Settings** are now pages of their own: **Preferences** (language, time zone and theme), **Account** (name, email and single sign-on accounts), **Security** (password and two-factor authentication), **API tokens**; for administrators **Geolocation** (moved out of Preferences) and **Single sign-on**. The old addresses (`/settings`, `/settings/profile`) lead to the new pages.
- **Security** asks for the password once more — or a passkey — before showing the second factors, as single sign-on does for administrators.
- **Second factors**: next to the authenticator app, which keeps working as it is, everyone can add **passkeys** (sign in without the password and the code) and switch on **codes by email**. Administrators can remove the second factors of somebody who lost them, from **Users**.
- **Periods**: *Yesterday* and any two days on a calendar join the presets, and every figure is compared with the period before.
- **The UTM tab** is called **Campaigns**, the Visitor tab **Visitors**.
- **⌘K** opens a palette to go to any site or page.
- The theme follows the system until someone picks light or dark.

## New settings

All optional, in `.env` (see `.env.example`):

| Variable | What for |
| --- | --- |
| `API_RATE_LIMIT` | REST API requests a minute, per token (120) |
| `PASSKEYS_USER_HANDLE_SECRET` | The secret of the passkeys' user handles (`APP_KEY` by default): set it before the first passkey if `APP_KEY` may change |
| `SSO_OIDC_*` | One single sign-on provider described in the environment instead of the interface |
| `SSO_ALLOW_INSECURE_HTTP` | Plain HTTP to a provider that is not on the same machine — development only |

## If you changed IndieStats

- **Views**: the Blade views of the application are replaced by React pages in `resources/js/pages`. Only the root view (`app.blade.php`) and the error pages are Blade.
- **Translations**: every text is now its own English key, in PHP (`__('Site added.')`) and in React (`t('Add site')`). The Italian keys of 1.x are gone: translations you added to `lang/extensions/{locale}.json` must be written again against the English texts. `TranslationCoverageTest` tells which are missing.
- **Styles**: `resources/scss` is gone; the interface uses Tailwind CSS 4 with the variables in `resources/css/app.css`.
- **Routes**: the JSON endpoints the old pages used (`/sites/{site}/stats/*`) are still there for the interface; for your own integrations use the [REST API](README.md#rest-api), which is versioned and documented.

## Afterwards

1. Sign in and open a site: the figures should match what 1.x showed for the same period.
2. Ask for an Excel export, to check that the queue worker is running.
3. As an administrator, check **Settings → Geolocation**: the databases you had are still installed.
4. Passkeys need the site on HTTPS with its final domain in `APP_URL`; codes by email need `MAIL_*`. Then add a passkey or switch codes on in **Settings → Security**.
5. If you want them: create an API token in **Settings → API tokens**, and connect a provider in **Settings → Single sign-on**.

If something goes wrong, the database backup of the update is in `storage/app/updates/backups`. To go back to 1.0.1 by hand, roll the new migrations back first — `php artisan migrate:rollback --step=3`, while the 2.0.0 files are still there — then check out 1.0.1 and run `composer install --no-dev`.
