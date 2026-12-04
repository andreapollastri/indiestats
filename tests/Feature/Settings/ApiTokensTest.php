<?php

namespace Tests\Feature\Settings;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ApiTokensTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_page_lists_the_tokens_of_the_user_only(): void
    {
        $user = User::factory()->admin()->create();
        $user->createToken('Report script', ['stats:read']);
        User::factory()->create()->createToken('Somebody else', ['stats:read']);

        $this->actingAs($user)->get(route('api-tokens.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('settings/api-tokens')
                ->has('tokens', 1)
                ->where('tokens.0.name', 'Report script')
                ->where('tokens.0.abilities', ['stats:read'])
                ->where('abilities', ['stats:read', 'sites:write', 'exports:write', 'users:read', 'users:write'])
                ->where('baseUrl', url('/api/v1'))
                ->where('specUrl', route('api.v1.openapi'))
                ->missing('tokens.0.token'));
    }

    public function test_a_token_is_created_shown_once_and_works(): void
    {
        $user = User::factory()->admin()->create();

        $response = $this->actingAs($user)->post(route('api-tokens.store'), [
            'name' => 'Report script',
            'abilities' => ['stats:read', 'exports:write'],
            'expires_in_days' => 30,
        ]);

        $response->assertRedirect()->assertSessionHas('success')->assertSessionHas('newToken');
        $plain = session('newToken');

        $token = $user->tokens()->sole();
        $this->assertSame(['stats:read', 'exports:write'], $token->abilities);
        $this->assertTrue($token->expires_at->between(now()->addDays(29), now()->addDays(31)));
        $this->assertNotSame($plain, $token->token);

        $this->app['auth']->forgetGuards();
        $this->withToken($plain)->getJson('/api/v1/me')->assertOk()->assertJsonPath('data.token.name', 'Report script');
    }

    public function test_a_token_without_expiry_and_without_abilities(): void
    {
        $user = User::factory()->admin()->create();

        $this->actingAs($user)->post(route('api-tokens.store'), ['name' => 'Forever', 'abilities' => ['stats:read']])->assertSessionHasNoErrors();
        $this->assertNull($user->tokens()->sole()->expires_at);

        $this->actingAs($user)->post(route('api-tokens.store'), ['name' => 'Nothing', 'abilities' => []])->assertSessionHasErrors('abilities');
        $this->actingAs($user)->post(route('api-tokens.store'), ['name' => 'Odd', 'abilities' => ['stats:read'], 'expires_in_days' => 7])->assertSessionHasErrors('expires_in_days');
    }

    public function test_a_base_user_cannot_give_a_token_the_abilities_of_an_administrator(): void
    {
        $user = User::factory()->base()->create();

        $this->actingAs($user)->get(route('api-tokens.index'))
            ->assertInertia(fn (Assert $page) => $page->where('abilities', ['stats:read', 'sites:write', 'exports:write']));

        $this->actingAs($user)->post(route('api-tokens.store'), ['name' => 'Sneaky', 'abilities' => ['users:write']])->assertSessionHasErrors('abilities.0');
        $this->assertSame(0, $user->tokens()->count());
    }

    public function test_a_token_is_revoked_only_by_its_owner(): void
    {
        $user = User::factory()->admin()->create();
        $mine = $user->createToken('Mine', ['stats:read'])->accessToken;
        $theirs = User::factory()->create()->createToken('Theirs', ['stats:read'])->accessToken;

        $this->actingAs($user)->delete(route('api-tokens.destroy', $theirs->id))->assertNotFound();
        $this->actingAs($user)->delete(route('api-tokens.destroy', $mine->id))->assertRedirect()->assertSessionHas('success');

        $this->assertNull($mine->fresh());
        $this->assertNotNull($theirs->fresh());
    }
}
