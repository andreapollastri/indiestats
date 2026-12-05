<?php

namespace App\Sso;

/**
 * Starting points for well-known providers. A preset only pre-fills the form: every provider is
 * plain OpenID Connect underneath. The list is the same in every application of the family.
 */
final class SsoPresets
{
    /**
     * @return list<array{id: string, name: string, issuer: string, scopes: string, email_claim: string, trust_email: bool, role_claim: ?string}>
     */
    public static function all(): array
    {
        return [
            // Checkin (checkin.web.ap.it) sends the role of the person in this application in `roles`.
            self::preset('checkin', 'Checkin', 'https://{host}', roleClaim: 'roles', scopes: 'openid profile email roles'),
            self::preset('entra', 'Microsoft Entra ID', 'https://login.microsoftonline.com/{tenant-id}/v2.0', roleClaim: 'groups'),
            self::preset('google', 'Google', 'https://accounts.google.com'),
            self::preset('okta', 'Okta', 'https://{your-domain}.okta.com', roleClaim: 'groups'),
            self::preset('keycloak', 'Keycloak', 'https://{host}/realms/{realm}', roleClaim: 'groups'),
            self::preset('authentik', 'Authentik', 'https://{host}/application/o/{application}/', roleClaim: 'groups'),
            self::preset('pocket-id', 'Pocket ID', 'https://{host}', roleClaim: 'groups'),
            self::preset('zitadel', 'Zitadel', 'https://{instance}.zitadel.cloud'),
            self::preset('custom', 'OpenID Connect', ''),
        ];
    }

    /**
     * @return list<string>
     */
    public static function ids(): array
    {
        return array_column(self::all(), 'id');
    }

    /**
     * @return array{id: string, name: string, issuer: string, scopes: string, email_claim: string, trust_email: bool, role_claim: ?string}
     */
    private static function preset(string $id, string $name, string $issuer, ?string $roleClaim = null, string $scopes = 'openid profile email'): array
    {
        return [
            'id' => $id,
            'name' => $name,
            'issuer' => $issuer,
            'scopes' => $scopes,
            'email_claim' => 'email',
            'trust_email' => false,
            'role_claim' => $roleClaim,
        ];
    }
}
