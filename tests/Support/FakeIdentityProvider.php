<?php

namespace Tests\Support;

use App\Sso\OidcClient;
use Firebase\JWT\JWT;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use OpenSSLAsymmetricKey;

/**
 * An OpenID Connect provider that lives in `Http::fake()`: discovery, signing keys, token endpoint
 * (which checks PKCE like a real one) and UserInfo.
 */
final class FakeIdentityProvider
{
    public const string ISSUER = 'https://idp.example.test';

    public const string CLIENT_ID = 'indiestats';

    /** @var array<string, OpenSSLAsymmetricKey> generated once per process: making an RSA key is slow */
    private static array $keys = [];

    public string $keyId = 'key-1';

    /** @var array<string, mixed> what the provider says about the person signing in */
    public array $person = [
        'sub' => 'subject-ada',
        'email' => 'ada@example.com',
        'email_verified' => true,
        'name' => 'Ada Lovelace',
    ];

    /** @var array<string, mixed> changes applied to the ID token after everything else (to forge bad tokens) */
    public array $tamper = [];

    /** @var array<string, mixed>|null */
    public ?array $userInfo = null;

    /** @var array<string, mixed> */
    public array $discovery;

    /** The key the ID token is signed with; the published keys always come from `$keyId`. */
    public ?string $signWithKeyId = null;

    /** A token to hand out instead of a properly signed one. */
    public ?string $forgedIdToken = null;

    /** @var list<array<string, mixed>> */
    public array $tokenRequests = [];

    public int $jwksRequests = 0;

    private ?string $nonce = null;

    private ?string $state = null;

    private ?string $codeChallenge = null;

    public function __construct()
    {
        $this->discovery = [
            'issuer' => self::ISSUER,
            'authorization_endpoint' => self::ISSUER.'/authorize',
            'token_endpoint' => self::ISSUER.'/token',
            'jwks_uri' => self::ISSUER.'/jwks',
            'userinfo_endpoint' => self::ISSUER.'/userinfo',
            'end_session_endpoint' => self::ISSUER.'/logout',
            'token_endpoint_auth_methods_supported' => ['client_secret_post', 'client_secret_basic'],
            'id_token_signing_alg_values_supported' => ['RS256'],
        ];
    }

    public static function start(): self
    {
        $provider = new self;

        Http::fake([
            self::ISSUER.'/.well-known/openid-configuration' => fn () => Http::response($provider->discovery),
            self::ISSUER.'/jwks' => function () use ($provider) {
                $provider->jwksRequests++;

                return Http::response(['keys' => [$provider->jwk($provider->keyId)]]);
            },
            self::ISSUER.'/token' => fn (Request $request) => $provider->token($request),
            self::ISSUER.'/userinfo' => fn () => Http::response($provider->userInfo ?? ['sub' => $provider->person['sub']]),
            '*' => Http::response('This address is not part of the fake provider.', 500),
        ]);

        return $provider;
    }

    /**
     * Plays the browser arriving at the provider: remembers what the application sent along.
     *
     * @return array<string, string> the query of the authorization request
     */
    public function receive(string $authorizationUrl): array
    {
        parse_str((string) parse_url($authorizationUrl, PHP_URL_QUERY), $query);

        $this->nonce = $query['nonce'] ?? null;
        $this->state = $query['state'] ?? null;
        $this->codeChallenge = $query['code_challenge'] ?? null;

        /** @var array<string, string> $query */
        return $query;
    }

    public function state(): ?string
    {
        return $this->state;
    }

    /**
     * @param  array<string, mixed>  $claims
     */
    public function idToken(array $claims = [], string $algorithm = 'RS256'): string
    {
        $payload = array_merge([
            'iss' => $this->discovery['issuer'],
            'aud' => self::CLIENT_ID,
            'iat' => time(),
            'exp' => time() + 300,
            'nonce' => $this->nonce,
        ], $this->person, $claims, $this->tamper);

        $keyId = $this->signWithKeyId ?? $this->keyId;

        return JWT::encode(array_filter($payload, fn ($value): bool => $value !== null), self::key($keyId), $algorithm, $keyId);
    }

    /**
     * @return array<string, string>
     */
    public function jwk(string $keyId): array
    {
        $details = openssl_pkey_get_details(self::key($keyId));

        return [
            'kty' => 'RSA',
            'use' => 'sig',
            'kid' => $keyId,
            'n' => JWT::urlsafeB64Encode($details['rsa']['n']),
            'e' => JWT::urlsafeB64Encode($details['rsa']['e']),
        ];
    }

    /**
     * The public key as PEM text: what an attacker has when trying to pass it off as an HMAC secret.
     */
    public function publicKeyPem(): string
    {
        return openssl_pkey_get_details(self::key($this->keyId))['key'];
    }

    /**
     * The claims a correct ID token would carry right now.
     *
     * @return array<string, mixed>
     */
    public function claims(): array
    {
        return array_merge([
            'iss' => $this->discovery['issuer'],
            'aud' => self::CLIENT_ID,
            'iat' => time(),
            'exp' => time() + 300,
            'nonce' => $this->nonce,
        ], $this->person);
    }

    private function token(Request $request): mixed
    {
        $form = $request->data();
        $this->tokenRequests[] = $form + ['authorization' => $request->header('Authorization')[0] ?? null];

        // PKCE, as a provider enforces it: the verifier must hash to the challenge sent at the start.
        if ($this->codeChallenge === null || OidcClient::codeChallenge((string) ($form['code_verifier'] ?? '')) !== $this->codeChallenge) {
            return Http::response(['error' => 'invalid_grant'], 400);
        }

        return Http::response(['token_type' => 'Bearer', 'access_token' => 'access-token-1', 'id_token' => $this->forgedIdToken ?? $this->idToken()]);
    }

    private static function key(string $keyId): OpenSSLAsymmetricKey
    {
        return self::$keys[$keyId] ??= openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
    }
}
