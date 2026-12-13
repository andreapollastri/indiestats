<?php

namespace Tests\Feature\Mcp;

use App\Api\TokenAbility;
use App\Mcp\McpScope;
use App\Mcp\Prompts\SetupTrackingPrompt;
use App\Mcp\Prompts\TrafficReportPrompt;
use App\Mcp\Servers\IndieStatsServer;
use App\Mcp\Tools\CreateGoalTool;
use App\Mcp\Tools\ListSitesTool;
use App\Mcp\Tools\SiteBreakdownTool;
use App\Mcp\Tools\SiteEventsTool;
use App\Mcp\Tools\SiteRealtimeTool;
use App\Mcp\Tools\SiteSummaryTool;
use App\Mcp\Tools\TrackingSetupTool;
use App\Models\Goal;
use App\Models\PageView;
use App\Models\Site;
use App\Models\TrackingEvent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class McpServerTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $member;

    private Site $blog;

    private Site $shop;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create(['timezone' => 'UTC', 'locale' => 'en']);
        $this->member = User::factory()->create(['timezone' => 'UTC', 'locale' => 'en']);
        $this->blog = $this->admin->ownedSites()->create(['name' => 'Blog', 'allowed_domains' => 'blog.example, www.blog.example']);
        $this->shop = $this->admin->ownedSites()->create(['name' => 'Shop', 'allowed_domains' => 'shop.example']);
        $this->blog->assignedUsers()->syncWithoutDetaching([$this->member->id]);

        $defaults = ['site_id' => $this->blog->id, 'is_bot' => false, 'search_query' => null, 'utm_source' => null, 'asn' => null, 'as_organization' => null];
        PageView::factory()->create([...$defaults, 'visitor_id' => 'visitor-one', 'path' => '/pricing', 'referrer_source' => 'google', 'country_code' => 'IT', 'device_type' => 'mobile', 'duration_seconds' => 40, 'created_at' => now()->subDays(1)]);
        PageView::factory()->create([...$defaults, 'visitor_id' => 'visitor-one', 'path' => '/', 'referrer_source' => 'google', 'country_code' => 'IT', 'device_type' => 'mobile', 'duration_seconds' => 20, 'created_at' => now()->subDays(1)]);
        PageView::factory()->create([...$defaults, 'visitor_id' => 'visitor-two', 'path' => '/pricing', 'referrer_source' => 'direct', 'country_code' => 'DE', 'device_type' => 'desktop', 'duration_seconds' => 60, 'created_at' => now()->subDays(2)]);
        PageView::factory()->create([...$defaults, 'visitor_id' => 'visitor-three', 'path' => '/', 'referrer_source' => 'bing', 'created_at' => now()->subDays(10)]);
        PageView::factory()->create([...$defaults, 'site_id' => $this->shop->id, 'visitor_id' => 'visitor-shop', 'path' => '/checkout-of-the-shop', 'created_at' => now()->subDays(1)]);

        TrackingEvent::factory()->create(['site_id' => $this->blog->id, 'visitor_id' => 'visitor-one', 'name' => 'signup', 'path' => '/pricing', 'properties' => ['plan' => 'pro'], 'created_at' => now()->subDay()]);
        TrackingEvent::factory()->create(['site_id' => $this->blog->id, 'visitor_id' => 'visitor-two', 'name' => 'signup', 'path' => '/pricing', 'properties' => null, 'created_at' => now()->subDays(2)]);
        Goal::factory()->create(['site_id' => $this->blog->id, 'label' => 'Signups', 'event_name' => 'signup']);
    }

    public function test_the_sites_are_those_the_person_can_open_with_a_week_of_figures(): void
    {
        IndieStatsServer::actingAs($this->admin)->tool(ListSitesTool::class)
            ->assertOk()
            ->assertStructuredContentPath('count', 2)
            ->assertStructuredContentPath('bound_to', null)
            ->assertStructuredContentPath('period.range', '7d')
            ->assertStructuredContentPath('sites.0.name', 'Blog')
            ->assertStructuredContentPath('sites.0.key', $this->blog->public_key)
            ->assertStructuredContentPath('sites.0.domains', ['blog.example', 'www.blog.example'])
            ->assertStructuredContentPath('sites.0.visitors', 2)
            ->assertStructuredContentPath('sites.0.pageviews', 3)
            ->assertStructuredContentPath('sites.0.pageviews_before', 1)
            ->assertStructuredContentPath('sites.0.mcp_url', url('/mcp/sites/'.$this->blog->public_key))
            ->assertStructuredContentPath('sites.1.name', 'Shop');

        // A base user sees the sites assigned to them.
        IndieStatsServer::actingAs($this->member)->tool(ListSitesTool::class)
            ->assertStructuredContentPath('count', 1)
            ->assertStructuredContentPath('sites.0.name', 'Blog')
            ->assertDontSee('Shop');
    }

    public function test_a_tool_needs_a_site_within_reach(): void
    {
        IndieStatsServer::actingAs($this->admin)->tool(SiteSummaryTool::class)->assertHasErrors(['Say which site']);
        IndieStatsServer::actingAs($this->admin)->tool(SiteSummaryTool::class, ['site' => 'shop'])->assertOk()->assertStructuredContentPath('site.name', 'Shop');
        IndieStatsServer::actingAs($this->admin)->tool(SiteSummaryTool::class, ['site' => 'www.blog.example'])->assertOk()->assertStructuredContentPath('site.name', 'Blog');

        // The member has one site: no need to name it. The shop is out of reach, by key or by name.
        IndieStatsServer::actingAs($this->member)->tool(SiteSummaryTool::class)->assertOk()->assertStructuredContentPath('site.name', 'Blog');
        IndieStatsServer::actingAs($this->member)->tool(SiteSummaryTool::class, ['site' => $this->shop->public_key])->assertHasErrors(['No site']);
        IndieStatsServer::actingAs($this->member)->tool(SiteSummaryTool::class, ['site' => 'Shop'])->assertHasErrors(['No site']);
    }

    public function test_the_summary_has_totals_the_period_before_and_the_trend(): void
    {
        $server = IndieStatsServer::actingAs($this->admin);

        $server->tool(SiteSummaryTool::class, ['site' => $this->blog->public_key])
            ->assertOk()
            ->assertStructuredContentPath('period.range', '7d')
            ->assertStructuredContentPath('period.from', now()->subDays(7)->toDateString())
            ->assertStructuredContentPath('period.timezone', 'UTC')
            ->assertStructuredContentPath('totals.visitors', 2)
            ->assertStructuredContentPath('totals.pageviews', 3)
            ->assertStructuredContentPath('previous.totals.pageviews', 1)
            ->assertStructuredContentPath('granularity', 'day')
            ->assertStructuredContentCount(8, 'series');

        $server->tool(SiteSummaryTool::class, ['site' => 'Blog', 'compare' => false, 'filters' => ['country' => 'IT', 'device' => 'mobile']])
            ->assertStructuredContentPath('previous', null)
            ->assertStructuredContentPath('period.filters', ['device' => 'mobile', 'country' => 'IT'])
            ->assertStructuredContentPath('totals.visitors', 1)
            ->assertStructuredContentPath('totals.pageviews', 2);

        $server->tool(SiteSummaryTool::class, ['site' => 'Blog', 'from' => now()->subDays(12)->toDateString(), 'to' => now()->subDays(8)->toDateString()])
            ->assertStructuredContentPath('period.range', 'custom')
            ->assertStructuredContentPath('totals.pageviews', 1);

        $server->tool(SiteSummaryTool::class, ['site' => 'Blog', 'range' => 'forever'])->assertHasErrors();
        $server->tool(SiteSummaryTool::class, ['site' => 'Blog', 'from' => '2020-01-01', 'to' => '2026-01-01'])->assertHasErrors(['The period is not valid']);
        $server->tool(SiteSummaryTool::class, ['site' => 'Blog', 'from' => now()->toDateString()])->assertHasErrors();
    }

    public function test_breakdowns_rank_the_visits_and_never_by_single_visitor(): void
    {
        $server = IndieStatsServer::actingAs($this->admin);

        $server->tool(SiteBreakdownTool::class, ['site' => 'Blog', 'dimension' => 'pages'])
            ->assertOk()
            ->assertStructuredContentPath('dimension', 'pages')
            ->assertStructuredContentPath('sorted_by', 'pageviews')
            ->assertStructuredContentPath('total', 2)
            ->assertStructuredContentPath('rows.0', ['value' => '/pricing', 'pageviews' => 2, 'visitors' => 2])
            ->assertStructuredContentPath('rows.1.value', '/');

        $server->tool(SiteBreakdownTool::class, ['site' => 'Blog', 'dimension' => 'sources', 'sort' => 'value', 'direction' => 'asc', 'per_page' => 1])
            ->assertStructuredContentPath('rows.0.value', 'direct')
            ->assertStructuredContentPath('last_page', 2);

        $server->tool(SiteBreakdownTool::class, ['site' => 'Blog', 'dimension' => 'events'])
            ->assertStructuredContentPath('sorted_by', 'count')
            ->assertStructuredContentPath('rows.0', ['value' => 'signup', 'count' => 2, 'visitors' => 2]);

        $server->tool(SiteBreakdownTool::class, ['site' => 'Blog', 'dimension' => 'countries', 'filters' => ['path' => '/pricing']])
            ->assertStructuredContentPath('total', 2);

        // Aggregates only: no breakdown by visitor, and no visitor identifier anywhere.
        $server->tool(SiteBreakdownTool::class, ['site' => 'Blog', 'dimension' => 'visitors'])->assertHasErrors();
        $server->tool(SiteBreakdownTool::class, ['site' => 'Blog'])->assertHasErrors();
        $this->assertNotContains('visitors', SiteBreakdownTool::dimensions());
        $server->tool(SiteBreakdownTool::class, ['site' => 'Blog', 'dimension' => 'pages', 'filters' => ['visitor_id' => 'visitor-one']])
            ->assertStructuredContentPath('total', 2)
            ->assertStructuredContentPath('period.filters', null);
    }

    public function test_events_and_goals_come_without_who_sent_them(): void
    {
        IndieStatsServer::actingAs($this->admin)->tool(SiteEventsTool::class, ['site' => 'Blog'])
            ->assertOk()
            ->assertStructuredContentPath('goals.0.label', 'Signups')
            ->assertStructuredContentPath('goals.0.conversions', 2)
            ->assertStructuredContentPath('goals.0.visitors', 2)
            ->assertStructuredContentPath('events.0', ['name' => 'signup', 'count' => 2, 'visitors' => 2])
            ->assertStructuredContentCount(2, 'latest_occurrences')
            ->assertStructuredContentPath('latest_occurrences.0.name', 'signup')
            ->assertStructuredContentPath('latest_occurrences.0.path', '/pricing')
            ->assertStructuredContentPath('latest_occurrences.0.properties', ['plan' => 'pro'])
            ->assertDontSee(['visitor-one', 'visitor-two', 'visitor_id']);

        IndieStatsServer::actingAs($this->admin)->tool(SiteEventsTool::class, ['site' => 'Blog', 'occurrences' => 0])
            ->assertStructuredContentPath('latest_occurrences', []);
    }

    public function test_real_time_shows_who_is_there_now(): void
    {
        PageView::factory()->create(['site_id' => $this->blog->id, 'visitor_id' => 'visitor-now', 'path' => '/launch', 'country_code' => 'IT', 'is_bot' => false, 'created_at' => now()->subSeconds(30)]);

        IndieStatsServer::actingAs($this->admin)->tool(SiteRealtimeTool::class, ['site' => 'Blog'])
            ->assertOk()
            ->assertStructuredContentPath('active_visitors', 1)
            ->assertStructuredContentPath('pageviews_last_5m', 1)
            ->assertStructuredContentPath('latest_pages.0.path', '/launch')
            ->assertStructuredContentPath('latest_pages.0.country', 'IT')
            ->assertStructuredContentCount(1, 'last_30_minutes')
            ->assertDontSee('visitor-now');
    }

    public function test_the_tracking_setup_has_the_snippet_the_domains_and_the_events(): void
    {
        IndieStatsServer::actingAs($this->admin)->tool(TrackingSetupTool::class, ['site' => 'Blog'])
            ->assertOk()
            ->assertSee('Tracking setup: Blog')
            ->assertSee('Data is arriving')
            ->assertSee('/i/'.$this->blog->public_key.'.js')
            ->assertSee('`blog.example`, `www.blog.example`')
            ->assertSee("indiestats.track('signup');")
            ->assertSee('call `create-goal`');

        $empty = $this->admin->ownedSites()->create(['name' => 'New', 'allowed_domains' => '']);
        IndieStatsServer::actingAs($this->admin)->tool(TrackingSetupTool::class, ['site' => $empty->public_key])
            ->assertSee('No pageview has arrived yet')
            ->assertSee('None is listed');
    }

    public function test_a_goal_is_created_for_an_event_once(): void
    {
        $server = IndieStatsServer::actingAs($this->admin);

        $server->tool(CreateGoalTool::class, ['site' => 'Blog', 'label' => 'Purchases', 'event_name' => 'purchase'])
            ->assertOk()
            ->assertStructuredContentPath('goal.event_name', 'purchase')
            ->assertStructuredContentPath('site.name', 'Blog');
        $this->assertDatabaseHas('goals', ['site_id' => $this->blog->id, 'label' => 'Purchases', 'event_name' => 'purchase']);

        $server->tool(CreateGoalTool::class, ['site' => 'Blog', 'label' => 'Again', 'event_name' => 'purchase'])->assertHasErrors(['already has a goal']);
        $server->tool(CreateGoalTool::class, ['site' => 'Blog', 'label' => 'No event'])->assertHasErrors();
        $this->assertSame(2, $this->blog->goals()->count());

        // The same event can be a goal of another site.
        $server->tool(CreateGoalTool::class, ['site' => 'Shop', 'label' => 'Purchases', 'event_name' => 'purchase'])->assertOk();
    }

    public function test_a_connection_bound_to_a_site_sees_only_that_one(): void
    {
        app(McpScope::class)->bind($this->blog);
        $server = IndieStatsServer::actingAs($this->admin);

        $server->tool(ListSitesTool::class)->assertStructuredContentPath('count', 1)->assertStructuredContentPath('bound_to', $this->blog->public_key)->assertDontSee('Shop');
        $server->tool(SiteSummaryTool::class)->assertOk()->assertStructuredContentPath('site.name', 'Blog');
        $server->tool(SiteBreakdownTool::class, ['dimension' => 'pages'])->assertOk()->assertDontSee('checkout-of-the-shop');
        $server->tool(SiteSummaryTool::class, ['site' => 'Shop'])->assertHasErrors(['bound to the site']);
        $server->tool(CreateGoalTool::class, ['site' => $this->shop->public_key, 'label' => 'x', 'event_name' => 'x'])->assertHasErrors(['bound to the site']);
        $this->assertSame(0, $this->shop->goals()->count());
    }

    public function test_the_prompts_guide_a_report_and_the_setup(): void
    {
        $server = IndieStatsServer::actingAs($this->admin);

        $server->prompt(TrafficReportPrompt::class, ['site' => 'Blog', 'range' => '30d'])
            ->assertOk()
            ->assertSee('Write a traffic report for the site "Blog"')
            ->assertSee('range `30d`')
            ->assertSee($this->blog->public_key);

        $server->prompt(SetupTrackingPrompt::class, ['site' => 'Blog', 'event' => 'a completed signup'])
            ->assertOk()
            ->assertSee('track this action as a custom event: a completed signup')
            ->assertSee('Tracking setup: Blog');

        $server->prompt(TrafficReportPrompt::class)->assertHasErrors();
    }

    public function test_the_server_describes_its_tools_by_what_the_token_can_do(): void
    {
        $names = fn (string $token): array => collect($this->rpc('/mcp', $token, 'tools/list')->assertOk()->json('result.tools'))->pluck('name')->all();
        $reading = ['list-sites', 'site-summary', 'site-breakdown', 'site-realtime', 'site-events', 'tracking-setup'];

        $this->assertSame($reading, $names($this->token($this->admin)));
        $this->assertSame([...$reading, 'create-goal'], $names($this->token($this->admin, [TokenAbility::StatsRead, TokenAbility::SitesWrite])));

        $tools = collect($this->rpc('/mcp', $this->token($this->admin, [TokenAbility::StatsRead, TokenAbility::SitesWrite]), 'tools/list')->json('result.tools'))->keyBy('name');
        $this->assertTrue($tools['site-summary']['annotations']['readOnlyHint']);
        $this->assertFalse($tools['create-goal']['annotations']['readOnlyHint']);
        $this->assertArrayHasKey('site', $tools['site-summary']['inputSchema']['properties']);
        $this->assertSame(['today', 'yesterday', '7d', '30d', '3m', '6m', '1y'], $tools['site-summary']['inputSchema']['properties']['range']['enum']);
        $this->assertArrayHasKey('country', $tools['site-summary']['inputSchema']['properties']['filters']['properties']);
        $this->assertArrayNotHasKey('visitor_id', $tools['site-summary']['inputSchema']['properties']['filters']['properties']);
        $this->assertNotContains('visitors', $tools['site-breakdown']['inputSchema']['properties']['dimension']['enum']);

        $this->assertSame(['traffic-report', 'setup-tracking'], collect($this->rpc('/mcp', $this->token($this->admin), 'prompts/list')->json('result.prompts'))->pluck('name')->all());

        $this->rpc('/mcp', $this->token($this->admin), 'initialize', ['protocolVersion' => '2025-06-18', 'capabilities' => [], 'clientInfo' => ['name' => 'test', 'version' => '1']])
            ->assertOk()
            ->assertJsonPath('result.serverInfo.name', 'IndieStats')
            ->assertJsonPath('result.serverInfo.version', trim(file_get_contents(base_path('VERSION'))));
    }

    public function test_the_endpoints_ask_for_a_token_that_reads_statistics(): void
    {
        $this->rpc('/mcp', null, 'tools/list')->assertUnauthorized();
        $this->rpc('/mcp/sites/'.$this->blog->public_key, null, 'tools/list')->assertUnauthorized();
        $this->rpc('/mcp', 'not-a-token', 'tools/list')->assertUnauthorized();
        $this->rpc('/mcp', $this->token($this->admin, [TokenAbility::ExportsWrite]), 'tools/list')->assertForbidden();

        $expired = $this->admin->createToken('old', [TokenAbility::StatsRead], now()->subDay())->plainTextToken;
        $this->rpc('/mcp', $expired, 'tools/list')->assertUnauthorized();
    }

    public function test_a_site_endpoint_is_bound_to_its_site_and_closed_to_who_cannot_open_it(): void
    {
        $admin = $this->token($this->admin);
        $endpoint = '/mcp/sites/'.$this->blog->public_key;

        $tools = collect($this->rpc($endpoint, $admin, 'tools/list')->assertOk()->json('result.tools'))->keyBy('name');
        $this->assertArrayNotHasKey('site', (array) $tools['site-summary']['inputSchema']['properties']);
        $this->assertStringContainsString('"Blog" (blog.example, www.blog.example)', $this->rpc($endpoint, $admin, 'initialize', ['protocolVersion' => '2025-06-18', 'capabilities' => [], 'clientInfo' => ['name' => 't', 'version' => '1']])->json('result.instructions'));

        $this->callTool($endpoint, $admin, 'site-summary')->assertJsonPath('result.structuredContent.totals.pageviews', 3);
        $this->callTool($endpoint, $admin, 'list-sites')->assertJsonPath('result.structuredContent.count', 1);

        $member = $this->token($this->member);
        $this->rpc($endpoint, $member, 'tools/list')->assertOk();
        $this->rpc('/mcp/sites/'.$this->shop->public_key, $member, 'tools/list')->assertNotFound();
        $this->rpc('/mcp/sites/not-a-key', $member, 'tools/list')->assertNotFound();

        // Losing the site closes its endpoint, with the same token.
        $this->blog->assignedUsers()->detach($this->member->id);
        $this->rpc($endpoint, $member, 'tools/list')->assertNotFound();
    }

    public function test_a_token_limited_to_a_site_reaches_that_site_everywhere(): void
    {
        $limited = $this->token($this->admin, [TokenAbility::StatsRead, TokenAbility::forSite($this->blog)]);

        // On the MCP server, from either endpoint.
        $this->callTool('/mcp', $limited, 'list-sites')->assertJsonPath('result.structuredContent.count', 1)->assertJsonPath('result.structuredContent.sites.0.name', 'Blog');
        $this->callTool('/mcp', $limited, 'site-summary')->assertJsonPath('result.structuredContent.site.name', 'Blog');
        $this->rpc('/mcp', $limited, 'tools/call', ['name' => 'site-summary', 'arguments' => ['site' => $this->shop->public_key]])->assertJsonPath('result.isError', true);
        $this->rpc('/mcp/sites/'.$this->shop->public_key, $limited, 'tools/list')->assertNotFound();
        $this->rpc('/mcp/sites/'.$this->blog->public_key, $limited, 'tools/list')->assertOk();

        // And on the REST API.
        $this->app['auth']->forgetGuards();
        $this->withToken($limited)->getJson('/api/v1/sites')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.name', 'Blog');
        $this->app['auth']->forgetGuards();
        $this->withToken($limited)->getJson('/api/v1/sites/'.$this->shop->public_key.'/summary')->assertForbidden();
        $this->app['auth']->forgetGuards();
        $this->withToken($limited)->getJson('/api/v1/sites/'.$this->blog->public_key.'/summary')->assertOk();
    }

    public function test_the_server_can_be_switched_off(): void
    {
        config(['api.mcp.enabled' => false]);

        $this->rpc('/mcp', $this->token($this->admin), 'tools/list')->assertNotFound();
        $this->rpc('/mcp/sites/'.$this->blog->public_key, $this->token($this->admin), 'tools/list')->assertNotFound();
    }

    /**
     * @param  list<string>  $abilities
     */
    private function token(User $user, array $abilities = [TokenAbility::StatsRead]): string
    {
        return $user->createToken('agent', $abilities)->plainTextToken;
    }

    /**
     * A JSON-RPC request the way Claude Code, Cursor and VS Code send it.
     *
     * @param  array<string, mixed>  $params
     */
    private function rpc(string $uri, ?string $token, string $method, array $params = []): TestResponse
    {
        $this->app['auth']->forgetGuards();

        return $this->withHeaders(array_filter([
            'Accept' => 'application/json, text/event-stream',
            'Authorization' => $token ? 'Bearer '.$token : null,
        ]))->postJson($uri, ['jsonrpc' => '2.0', 'id' => 1, 'method' => $method, 'params' => (object) $params]);
    }

    /**
     * @param  array<string, mixed>  $arguments
     */
    private function callTool(string $uri, string $token, string $name, array $arguments = []): TestResponse
    {
        return $this->rpc($uri, $token, 'tools/call', ['name' => $name, 'arguments' => (object) $arguments])->assertOk();
    }
}
