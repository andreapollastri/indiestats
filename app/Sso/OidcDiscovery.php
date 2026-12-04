<?php

namespace App\Sso;

/**
 * What a provider publishes at `/.well-known/openid-configuration`, reduced to what is used here.
 */
final readonly class OidcDiscovery
{
    /**
     * @param  list<string>  $tokenAuthMethods
     * @param  list<string>  $signingAlgorithms
     */
    public function __construct(
        public string $issuer,
        public string $authorizationEndpoint,
        public string $tokenEndpoint,
        public string $jwksUri,
        public ?string $userinfoEndpoint,
        public ?string $endSessionEndpoint,
        public array $tokenAuthMethods,
        public array $signingAlgorithms,
    ) {}

    /**
     * @param  array<string, mixed>  $document
     */
    public static function fromDocument(array $document): self
    {
        foreach (['issuer', 'authorization_endpoint', 'token_endpoint', 'jwks_uri'] as $required) {
            if (! is_string($document[$required] ?? null) || $document[$required] === '') {
                throw SsoException::because('discovery', __('The provider does not publish a usable OpenID Connect configuration.'));
            }
        }

        return new self(
            issuer: $document['issuer'],
            authorizationEndpoint: $document['authorization_endpoint'],
            tokenEndpoint: $document['token_endpoint'],
            jwksUri: $document['jwks_uri'],
            userinfoEndpoint: is_string($document['userinfo_endpoint'] ?? null) ? $document['userinfo_endpoint'] : null,
            endSessionEndpoint: is_string($document['end_session_endpoint'] ?? null) ? $document['end_session_endpoint'] : null,
            // The specification's default when the provider says nothing.
            tokenAuthMethods: self::strings($document['token_endpoint_auth_methods_supported'] ?? ['client_secret_basic']),
            signingAlgorithms: self::strings($document['id_token_signing_alg_values_supported'] ?? []),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'issuer' => $this->issuer,
            'authorization_endpoint' => $this->authorizationEndpoint,
            'token_endpoint' => $this->tokenEndpoint,
            'jwks_uri' => $this->jwksUri,
            'userinfo_endpoint' => $this->userinfoEndpoint,
            'end_session_endpoint' => $this->endSessionEndpoint,
            'token_endpoint_auth_methods_supported' => $this->tokenAuthMethods,
            'id_token_signing_alg_values_supported' => $this->signingAlgorithms,
        ];
    }

    /**
     * @return list<string>
     */
    private static function strings(mixed $value): array
    {
        return is_array($value) ? array_values(array_filter($value, is_string(...))) : [];
    }
}
