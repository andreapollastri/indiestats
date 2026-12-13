<?php

namespace Tests\Feature\Mcp;

use App\Api\TokenAbility;
use App\Models\Site;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class McpPanelTest extends TestCase
{
    use RefreshDatabase;

    private User $member;

    private Site $blog;

    private Site $shop;

    protected function setUp(): void
    {
        parent::setUp();

        $admin = User::factory()->admin()->create();
        $this->member = User::factory()->create();
        $this->blog = $admin->ownedSites()->create(['name' => 'Blog', 'allowed_domains' => 'blog.example']);
        $this->shop = $admin->ownedSites()->create(['name' => 'Shop', 'allowed_domains' => 'shop.example']);
        $this->blog->assignedUsers()->syncWithoutDetaching([$this->member->id]);
        $this->actingAs($this->member);
    }

    public function test_a_site_page_has_the_address_of_its_mcp_server(): void
    {
        $this->get(route('sites.show', $this->blog->public_key))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('sites/show')
                ->where('mcp.endpoint', url('/mcp/sites/'.$this->blog->public_key))
                ->where('mcp.new_token', null));
    }

    public function test_a_token_for_one_site_is_made_from_its_page_and_shown_once(): void
    {
        $this->from(route('sites.show', $this->blog->public_key))
            ->post(route('api-tokens.store'), ['name' => 'MCP · Blog', 'abilities' => ['stats:read'], 'site' => $this->blog->public_key, 'expires_in_days' => null])
            ->assertRedirect(route('sites.show', $this->blog->public_key))
            ->assertSessionHasNoErrors();

        $token = $this->member->tokens()->sole();
        $this->assertSame(['stats:read', 'site:'.$this->blog->public_key], $token->abilities);
        $this->assertSame([$this->blog->public_key], TokenAbility::siteKeys($token));
        $this->assertNull($token->expires_at);

        $this->get(route('sites.show', $this->blog->public_key))
            ->assertInertia(fn (Assert $page) => $page->where('mcp.new_token', fn ($plain) => is_string($plain) && str_contains($plain, '|')));
        $this->get(route('sites.show', $this->blog->public_key))
            ->assertInertia(fn (Assert $page) => $page->where('mcp.new_token', null));

        // Settings name what it opens, and keep the limit out of the list of permissions.
        $this->get(route('api-tokens.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('tokens.0.abilities', ['stats:read'])
                ->where('tokens.0.site', 'Blog')
                ->where('mcpUrl', url('/mcp')));
    }

    public function test_a_token_is_limited_only_to_a_site_within_reach_and_only_to_read(): void
    {
        $this->post(route('api-tokens.store'), ['name' => 'x', 'abilities' => ['stats:read'], 'site' => $this->shop->public_key])->assertSessionHasErrors('site');
        $this->post(route('api-tokens.store'), ['name' => 'x', 'abilities' => ['stats:read'], 'site' => 'not-a-key'])->assertSessionHasErrors('site');
        $this->post(route('api-tokens.store'), ['name' => 'x', 'abilities' => ['stats:read', 'sites:write'], 'site' => $this->blog->public_key])->assertSessionHasErrors('site');
        $this->assertSame(0, $this->member->tokens()->count());

        $this->post(route('api-tokens.store'), ['name' => 'Reports', 'abilities' => ['stats:read', 'exports:write'], 'site' => $this->blog->public_key])->assertSessionHasNoErrors();
        $this->assertSame(['stats:read', 'exports:write', 'site:'.$this->blog->public_key], $this->member->tokens()->sole()->abilities);
    }

    public function test_a_token_without_a_limit_is_as_before(): void
    {
        $this->post(route('api-tokens.store'), ['name' => 'Everything I see', 'abilities' => ['stats:read']])->assertSessionHasNoErrors();

        $token = $this->member->tokens()->sole();
        $this->assertSame(['stats:read'], $token->abilities);
        $this->assertNull(TokenAbility::siteKeys($token));

        $this->get(route('api-tokens.index'))->assertInertia(fn (Assert $page) => $page->where('tokens.0.site', null));
    }

    public function test_switched_off_the_page_says_nothing_of_it(): void
    {
        config(['api.mcp.enabled' => false]);

        $this->get(route('sites.show', $this->blog->public_key))->assertInertia(fn (Assert $page) => $page->where('mcp', null));
        $this->get(route('api-tokens.index'))->assertInertia(fn (Assert $page) => $page->where('mcpUrl', null));
    }
}
