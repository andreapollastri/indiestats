<?php

namespace Tests\Feature\Api;

use App\Api\TokenAbility;
use App\Models\User;

class AuthenticationTest extends ApiTestCase
{
    public function test_without_a_token_the_api_answers_401_in_json(): void
    {
        $this->get('/api/v1/sites')->assertUnauthorized()->assertJson(['message' => 'Unauthenticated.']);
        $this->getJson('/api/v1/me')->assertUnauthorized();
    }

    public function test_a_real_token_signs_requests_and_records_its_use(): void
    {
        $user = User::factory()->admin()->create();
        $token = $user->createToken('script', [TokenAbility::StatsRead]);

        $this->withToken($token->plainTextToken)->getJson('/api/v1/me')
            ->assertOk()
            ->assertJsonPath('data.user.email', $user->email)
            ->assertJsonPath('data.user.role', 'admin')
            ->assertJsonPath('data.token.name', 'script')
            ->assertJsonPath('data.token.abilities', ['stats:read']);

        $this->assertNotNull($token->accessToken->fresh()->last_used_at);
    }

    public function test_an_expired_or_revoked_token_is_refused(): void
    {
        $user = User::factory()->admin()->create();
        $expired = $user->createToken('old', [TokenAbility::StatsRead], now()->subMinute());
        $revoked = $user->createToken('gone', [TokenAbility::StatsRead]);
        $revoked->accessToken->delete();

        $this->withToken($expired->plainTextToken)->getJson('/api/v1/me')->assertUnauthorized();
        $this->app['auth']->forgetGuards();
        $this->withToken($revoked->plainTextToken)->getJson('/api/v1/me')->assertUnauthorized();
    }

    public function test_a_session_of_the_browser_does_not_open_the_api(): void
    {
        $this->actingAs(User::factory()->admin()->create())->getJson('/api/v1/sites')->assertUnauthorized();
    }

    public function test_each_route_asks_for_its_ability(): void
    {
        $user = $this->token(abilities: [TokenAbility::ExportsWrite]);
        $site = $this->site($user);

        $this->getJson('/api/v1/sites')->assertForbidden();
        $this->getJson("/api/v1/sites/{$site->public_key}/summary")->assertForbidden();
        $this->postJson('/api/v1/sites', ['name' => 'New', 'allowed_domains' => 'new.example'])->assertForbidden();
        $this->getJson('/api/v1/users')->assertForbidden();
    }

    public function test_answers_follow_the_language_of_the_owner(): void
    {
        $user = $this->token(User::factory()->admin()->create(['locale' => 'it', 'timezone' => 'UTC']));
        $site = $this->site($user);

        $this->getJson("/api/v1/sites/{$site->public_key}/breakdowns/visitor_types")
            ->assertOk()
            ->assertJsonPath('data.0.value', 'human')
            ->assertJsonPath('data.0.label', 'Visitatori umani');
    }

    public function test_requests_are_rate_limited_per_token(): void
    {
        config(['api.rate_limit' => 2]);
        $this->token();

        $this->getJson('/api/v1/me')->assertOk()->assertHeader('X-RateLimit-Limit', '2');
        $this->getJson('/api/v1/me')->assertOk();
        $this->getJson('/api/v1/me')->assertTooManyRequests();
    }
}
