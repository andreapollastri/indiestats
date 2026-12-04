<?php

namespace App\Sso;

use App\Models\SsoProvider;
use Firebase\JWT\JWK;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

/**
 * The relying-party side of OpenID Connect for one provider: Authorization Code flow with PKCE,
 * ID token checked against the provider's published keys.
 */
final class OidcClient
{
    /** Signature algorithms accepted for an ID token: asymmetric ones only, never `none` or HMAC. */
    private const array ALGORITHMS = ['RS256', 'RS384', 'RS512', 'PS256', 'ES256', 'ES384', 'EdDSA'];

    public function __construct(private readonly SsoProvider $provider) {}

    public static function for(SsoProvider $provider): self
    {
        return new self($provider);
    }

    public function discovery(bool $fresh = false): OidcDiscovery
    {
        $key = $this->cacheKey('discovery');

        if ($fresh) {
            Cache::forget($key);
        }

        /** @var array<string, mixed> $document */
        $document = Cache::remember($key, $this->cacheSeconds(), function (): array {
            $issuer = rtrim($this->provider->issuer, '/');
            $this->assertAllowedUrl($issuer);

            $discovery = OidcDiscovery::fromDocument($this->getJson("{$issuer}/.well-known/openid-configuration", 'discovery'));

            // A document that names another issuer was not written for the address it was fetched from.
            if (rtrim($discovery->issuer, '/') !== $issuer) {
                throw SsoException::because('issuer-mismatch', __('The provider describes itself with a different issuer address than the one configured.'));
            }

            foreach ([$discovery->authorizationEndpoint, $discovery->tokenEndpoint, $discovery->jwksUri] as $endpoint) {
                $this->assertAllowedUrl($endpoint);
            }

            return $discovery->toArray();
        });

        return OidcDiscovery::fromDocument($document);
    }

    /**
     * Where to send the browser. `$codeVerifier` stays in the session: only its hash travels.
     */
    public function authorizationUrl(string $redirectUri, string $state, string $nonce, string $codeVerifier): string
    {
        $query = http_build_query([
            'response_type' => 'code',
            'client_id' => $this->provider->client_id,
            'redirect_uri' => $redirectUri,
            'scope' => implode(' ', $this->provider->scopeList()),
            'state' => $state,
            'nonce' => $nonce,
            'code_challenge' => self::codeChallenge($codeVerifier),
            'code_challenge_method' => 'S256',
        ], '', '&', PHP_QUERY_RFC3986);

        $endpoint = $this->discovery()->authorizationEndpoint;

        return $endpoint.(str_contains($endpoint, '?') ? '&' : '?').$query;
    }

    public static function codeChallenge(string $codeVerifier): string
    {
        return rtrim(strtr(base64_encode(hash('sha256', $codeVerifier, true)), '+/', '-_'), '=');
    }

    /**
     * Trades the authorization code for tokens.
     *
     * @return array{id_token: string, access_token: ?string}
     */
    public function exchange(string $code, string $redirectUri, string $codeVerifier): array
    {
        $discovery = $this->discovery();
        $secret = $this->provider->secret();

        $form = [
            'grant_type' => 'authorization_code',
            'code' => $code,
            'redirect_uri' => $redirectUri,
            'code_verifier' => $codeVerifier,
        ];

        $request = $this->http();

        if ($secret === null || in_array('client_secret_post', $discovery->tokenAuthMethods, true)) {
            $form['client_id'] = $this->provider->client_id;
            if ($secret !== null) {
                $form['client_secret'] = $secret;
            }
        } else {
            $request = $request->withBasicAuth(rawurlencode($this->provider->client_id), rawurlencode($secret));
        }

        try {
            $response = $request->asForm()->post($discovery->tokenEndpoint, $form);
        } catch (ConnectionException) {
            throw SsoException::because('token-unreachable', __('The provider could not be reached. Try again in a moment.'));
        }

        $idToken = $response->json('id_token');

        if ($response->failed() || ! is_string($idToken) || $idToken === '') {
            throw SsoException::because(
                'token-rejected:'.Str::limit((string) $response->json('error', (string) $response->status()), 60, ''),
                __('The provider did not complete the sign-in. Try again.'),
            );
        }

        $accessToken = $response->json('access_token');

        return ['id_token' => $idToken, 'access_token' => is_string($accessToken) && $accessToken !== '' ? $accessToken : null];
    }

    /**
     * Checks signature, issuer, audience, expiry and nonce, and returns the claims.
     *
     * @return array<string, mixed>
     */
    public function verifyIdToken(string $idToken, string $nonce): array
    {
        $invalid = fn (string $reason): SsoException => SsoException::because("id-token:{$reason}", __('The provider sent a sign-in that could not be verified.'));

        $segments = explode('.', $idToken);
        $header = count($segments) === 3 ? json_decode(JWT::urlsafeB64Decode($segments[0]), true) : null;

        if (! is_array($header) || ! is_string($header['alg'] ?? null)) {
            throw $invalid('malformed');
        }

        $discovery = $this->discovery();
        $algorithm = $header['alg'];

        if (! in_array($algorithm, self::ALGORITHMS, true)
            || ($discovery->signingAlgorithms !== [] && ! in_array($algorithm, $discovery->signingAlgorithms, true))) {
            throw $invalid('algorithm');
        }

        $keyId = is_string($header['kid'] ?? null) ? $header['kid'] : null;
        $key = $this->signingKey($algorithm, $keyId) ?? throw $invalid('unknown-key');

        $previousLeeway = JWT::$leeway;
        JWT::$leeway = (int) config('sso.clock_skew', 60);

        try {
            /** @var array<string, mixed> $claims */
            $claims = json_decode(json_encode(JWT::decode($idToken, $key), JSON_THROW_ON_ERROR), true, flags: JSON_THROW_ON_ERROR);
        } catch (Throwable) {
            throw $invalid('signature-or-time');
        } finally {
            JWT::$leeway = $previousLeeway;
        }

        if (! is_string($claims['iss'] ?? null) || rtrim($claims['iss'], '/') !== rtrim($discovery->issuer, '/')) {
            throw $invalid('issuer');
        }

        $audiences = array_values(array_filter((array) ($claims['aud'] ?? []), is_string(...)));
        $authorizedParty = $claims['azp'] ?? null;

        if (! in_array($this->provider->client_id, $audiences, true)
            || (count($audiences) > 1 && $authorizedParty !== $this->provider->client_id)
            || ($authorizedParty !== null && $authorizedParty !== $this->provider->client_id)) {
            throw $invalid('audience');
        }

        if (! is_numeric($claims['exp'] ?? null)) {
            throw $invalid('no-expiry');
        }

        if (! is_string($claims['nonce'] ?? null) || ! hash_equals($nonce, $claims['nonce'])) {
            throw $invalid('nonce');
        }

        if (! is_string($claims['sub'] ?? null) || $claims['sub'] === '' || strlen($claims['sub']) > 191) {
            throw $invalid('subject');
        }

        return $claims;
    }

    /**
     * Claims from the UserInfo endpoint, for providers that keep the email out of the ID token.
     *
     * @return array<string, mixed>
     */
    public function userInfo(string $accessToken, string $subject): array
    {
        $endpoint = $this->discovery()->userinfoEndpoint;

        if ($endpoint === null) {
            return [];
        }

        try {
            $this->assertAllowedUrl($endpoint);
            $response = $this->http()->withToken($accessToken)->acceptJson()->get($endpoint);
        } catch (ConnectionException|SsoException) {
            return [];
        }

        $claims = $response->successful() ? $response->json() : null;

        // An answer about somebody else must not be mixed with the verified ID token.
        return is_array($claims) && ($claims['sub'] ?? null) === $subject ? $claims : [];
    }

    /**
     * Where to send the browser to end the session at the provider too, when the provider supports it.
     */
    public function endSessionUrl(?string $idToken, string $returnTo): ?string
    {
        try {
            $endpoint = $this->discovery()->endSessionEndpoint;
        } catch (Throwable) {
            return null;
        }

        if ($endpoint === null) {
            return null;
        }

        $query = http_build_query(array_filter([
            'id_token_hint' => $idToken,
            'client_id' => $this->provider->client_id,
            'post_logout_redirect_uri' => $returnTo,
        ]), '', '&', PHP_QUERY_RFC3986);

        return $endpoint.(str_contains($endpoint, '?') ? '&' : '?').$query;
    }

    /**
     * Forgets what is cached about the provider (after its address changes).
     */
    public function forget(): void
    {
        Cache::forget($this->cacheKey('discovery'));
        Cache::forget($this->cacheKey('jwks'));
    }

    /**
     * The key that signed the token. Keys are cached; an unknown key id means the provider may have
     * rotated its keys, so they are fetched again — at most once a minute.
     */
    private function signingKey(string $algorithm, ?string $keyId): ?Key
    {
        $key = $this->pickKey($this->keySet(), $algorithm, $keyId);

        if ($key === null && Cache::add($this->cacheKey('jwks-refreshed'), true, 60)) {
            Cache::forget($this->cacheKey('jwks'));
            $key = $this->pickKey($this->keySet(), $algorithm, $keyId);
        }

        return $key;
    }

    /**
     * @param  list<array<string, mixed>>  $keys
     */
    private function pickKey(array $keys, string $algorithm, ?string $keyId): ?Key
    {
        $candidates = array_values(array_filter($keys, fn (array $jwk): bool => ($jwk['use'] ?? 'sig') === 'sig'
            && in_array($jwk['kty'] ?? null, ['RSA', 'EC', 'OKP'], true)
            && (! isset($jwk['alg']) || $jwk['alg'] === $algorithm)
            && ($keyId === null || ($jwk['kid'] ?? null) === $keyId)));

        // Without a key id the choice is safe only when there is exactly one key.
        if (count($candidates) !== 1) {
            return null;
        }

        try {
            return JWK::parseKey($candidates[0], $algorithm);
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function keySet(): array
    {
        /** @var list<array<string, mixed>> $keys */
        $keys = Cache::remember($this->cacheKey('jwks'), $this->cacheSeconds(), function (): array {
            $keys = $this->getJson($this->discovery()->jwksUri, 'jwks')['keys'] ?? null;

            if (! is_array($keys)) {
                throw SsoException::because('jwks', __('The provider does not publish its signing keys.'));
            }

            return array_values(array_filter($keys, is_array(...)));
        });

        return $keys;
    }

    /**
     * @return array<string, mixed>
     */
    private function getJson(string $url, string $what): array
    {
        try {
            $response = $this->http()->acceptJson()->get($url);
        } catch (ConnectionException) {
            throw SsoException::because("{$what}-unreachable", __('The provider could not be reached. Try again in a moment.'));
        }

        $document = $response->successful() ? $response->json() : null;

        if (! is_array($document)) {
            throw SsoException::because("{$what}-invalid", __('The provider does not publish a usable OpenID Connect configuration.'));
        }

        return $document;
    }

    private function http(): PendingRequest
    {
        // No redirects: an endpoint that moves elsewhere would escape the checks made on its address.
        return Http::timeout((int) config('sso.http_timeout', 8))->connectTimeout(5)->withoutRedirecting();
    }

    /**
     * HTTPS only, except for a provider on this machine or when development explicitly allows HTTP.
     */
    private function assertAllowedUrl(string $url): void
    {
        $scheme = Str::lower((string) parse_url($url, PHP_URL_SCHEME));
        $host = Str::lower((string) parse_url($url, PHP_URL_HOST));

        $local = in_array($host, ['localhost', '127.0.0.1', '[::1]'], true) || str_ends_with($host, '.localhost');

        if ($host === '' || ! ($scheme === 'https' || ($scheme === 'http' && ($local || config('sso.allow_insecure_http'))))) {
            throw SsoException::because('insecure-url', __('The provider must be reached over HTTPS.'));
        }
    }

    private function cacheKey(string $what): string
    {
        return 'sso:'.$what.':'.sha1($this->provider->issuer);
    }

    private function cacheSeconds(): int
    {
        return max(60, (int) config('sso.cache_seconds', 3600));
    }
}
