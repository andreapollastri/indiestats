<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Audit log
    |--------------------------------------------------------------------------
    |
    | Who signed in, who tried, and who changed what. Administrators read it in
    | the interface and can export it as CSV. It is kept for a limited time and
    | holds no more personal data than it needs (GDPR, art. 5 and 32):
    |
    | - entries older than `retention_days` are deleted every night;
    | - passwords, secrets, tokens and codes are never written;
    | - with `mask_ip` on, addresses are shortened (IPv4 /24, IPv6 /48);
    | - when an account is deleted, its entries keep what happened but lose
    |   who it was: name, email, address and browser are replaced.
    |
    */

    'enabled' => (bool) env('AUDIT_ENABLED', true),

    'retention_days' => max(1, (int) env('AUDIT_RETENTION_DAYS', 365)),

    'mask_ip' => (bool) env('AUDIT_MASK_IP', false),

    'store_user_agent' => (bool) env('AUDIT_STORE_USER_AGENT', true),

    // Attributes never written, in any model and in any property of an entry (matched by name).
    'hidden' => [
        'password', 'password_confirmation', 'current_password', 'remember_token', 'token', 'api_token',
        'secret', 'client_secret', 'two_factor_secret', 'two_factor_recovery_codes', 'recovery_codes',
        'app_authentication_secret', 'app_authentication_recovery_codes', 'google2fa_secret', 'code',
        'credential', 'private_key', 'secret_key', 'access_key', 'invitation_token', 'authorization_token',
        'verification_token', 'license_key', 'geoip_maxmind_license_key',
    ],

];
