<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Provider configured in the environment
    |--------------------------------------------------------------------------
    |
    | Providers are normally managed in Settings → Single sign-on. An
    | installation that prefers files can describe one OpenID Connect provider
    | here instead: it appears in the interface as read-only. It is active when
    | the issuer and the client id are set.
    |
    */

    'provider' => [
        'slug' => env('SSO_OIDC_SLUG', 'sso'),
        'name' => env('SSO_OIDC_NAME', 'Single sign-on'),
        'issuer' => env('SSO_OIDC_ISSUER'),
        'client_id' => env('SSO_OIDC_CLIENT_ID'),
        'client_secret' => env('SSO_OIDC_CLIENT_SECRET'),
        'scopes' => env('SSO_OIDC_SCOPES', 'openid profile email'),
        'email_claim' => env('SSO_OIDC_EMAIL_CLAIM', 'email'),
        'trust_email' => (bool) env('SSO_OIDC_TRUST_EMAIL', false),
        'create_users' => (bool) env('SSO_OIDC_CREATE_USERS', false),
        'allowed_domains' => env('SSO_OIDC_ALLOWED_DOMAINS'),
        'default_role' => env('SSO_OIDC_DEFAULT_ROLE'),
        // The claim that carries roles or groups (dots reach inside objects: `realm_access.roles`), and
        // how its values become roles here: "provider-value=role, other-value=other-role".
        'role_claim' => env('SSO_OIDC_ROLE_CLAIM'),
        'role_map' => env('SSO_OIDC_ROLE_MAP'),
        'sync_roles' => (bool) env('SSO_OIDC_SYNC_ROLES', false),
        'requires_second_factor' => (bool) env('SSO_OIDC_REQUIRES_SECOND_FACTOR', false),
        'logout_at_provider' => (bool) env('SSO_OIDC_LOGOUT_AT_PROVIDER', false),
    ],

    /*
    |--------------------------------------------------------------------------
    | Talking to providers
    |--------------------------------------------------------------------------
    |
    | Providers must be reached over HTTPS. Plain HTTP is accepted only for a
    | provider on this machine (localhost), or everywhere when the option below
    | is on — meant for development, never for production.
    |
    */

    'allow_insecure_http' => (bool) env('SSO_ALLOW_INSECURE_HTTP', false),

    'http_timeout' => (int) env('SSO_HTTP_TIMEOUT', 8),

    // Seconds the discovery document and the signing keys of a provider are kept.
    'cache_seconds' => (int) env('SSO_CACHE_SECONDS', 3600),

    // Seconds of clock difference tolerated when checking an ID token.
    'clock_skew' => 60,

];
