<?php

namespace Tests\Feature;

use App\Models\PageView;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SiteStatsDataTablesTest extends TestCase
{
    use RefreshDatabase;

    public function test_events_datatable_returns_valid_json_for_authenticated_owner(): void
    {
        $user = User::factory()->admin()->create([
            'timezone' => 'Europe/Rome',
        ]);

        $site = $user->ownedSites()->create([
            'name' => 'Test site',
            'allowed_domains' => 'example.com',
        ]);

        $response = $this->actingAs($user)->postJson(
            route('sites.stats.datatables', $site->public_key),
            [
                'type' => 'events',
                'range' => '7d',
                'draw' => 1,
                'start' => 0,
                'length' => 10,
            ]
        );

        $response->assertOk();
        $response->assertJsonStructure([
            'draw',
            'recordsTotal',
            'recordsFiltered',
            'data',
        ]);
    }

    public function test_os_datatable_returns_valid_json_for_authenticated_owner(): void
    {
        $user = User::factory()->admin()->create([
            'timezone' => 'Europe/Rome',
        ]);

        $site = $user->ownedSites()->create([
            'name' => 'Test site',
            'allowed_domains' => 'example.com',
        ]);

        $response = $this->actingAs($user)->postJson(
            route('sites.stats.datatables', $site->public_key),
            [
                'type' => 'os',
                'range' => '7d',
                'draw' => 1,
                'start' => 0,
                'length' => 10,
            ]
        );

        $response->assertOk();
        $response->assertJsonStructure([
            'draw',
            'recordsTotal',
            'recordsFiltered',
            'data',
        ]);
    }

    public function test_utm_campaign_datatable_returns_valid_json_for_authenticated_owner(): void
    {
        $user = User::factory()->admin()->create([
            'timezone' => 'Europe/Rome',
        ]);

        $site = $user->ownedSites()->create([
            'name' => 'Test site',
            'allowed_domains' => 'example.com',
        ]);

        $response = $this->actingAs($user)->postJson(
            route('sites.stats.datatables', $site->public_key),
            [
                'type' => 'utm_campaign',
                'range' => '7d',
                'draw' => 1,
                'start' => 0,
                'length' => 10,
            ]
        );

        $response->assertOk();
        $response->assertJsonStructure([
            'draw',
            'recordsTotal',
            'recordsFiltered',
            'data',
        ]);
    }

    public function test_site_page_speaks_the_user_locale(): void
    {
        $user = User::factory()->admin()->create(['locale' => 'it']);
        $site = $user->ownedSites()->create([
            'name' => 'Test site',
            'allowed_domains' => 'example.com',
        ]);

        $response = $this->actingAs($user)->get(route('sites.show', [
            'site' => $site->public_key,
            'range' => '7d',
        ]));

        $response->assertOk();
        $response->assertSee('<html lang="it">', false);
        $response->assertInertia(fn (Assert $page) => $page->component('sites/show')->where('locale', 'it'));
    }

    public function test_site_analytics_tabs_render_dedicated_sections(): void
    {
        $user = User::factory()->admin()->create(['locale' => 'it']);
        $site = $user->ownedSites()->create([
            'name' => 'Test site',
            'allowed_domains' => 'example.com',
        ]);

        foreach (['summary', 'realtime', 'content', 'traffic', 'utm', 'tech', 'geo', 'visitor', 'events'] as $tab) {
            $this->actingAs($user)->get(route('sites.show', [
                'site' => $site->public_key,
                'range' => '7d',
                'tab' => $tab,
            ]))->assertOk()->assertInertia(fn (Assert $page) => $page->component('sites/show')->where('tab', $tab));
        }

        $this->actingAs($user)->get(route('sites.show', ['site' => $site->public_key, 'tab' => 'nope']))
            ->assertInertia(fn (Assert $page) => $page->where('tab', 'summary'));
    }

    public function test_site_page_keeps_the_active_filters(): void
    {
        $user = User::factory()->admin()->create(['locale' => 'it']);
        $site = $user->ownedSites()->create([
            'name' => 'Test site',
            'allowed_domains' => 'example.com',
        ]);

        $response = $this->actingAs($user)->get(route('sites.show', [
            'site' => $site->public_key,
            'range' => '7d',
            'tab' => 'tech',
            'filter_utm_source' => 'cernusco.city',
            'filter_unknown' => 'ignored',
        ]));

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->where('tab', 'tech')
            ->where('filters', ['filter_utm_source' => 'cernusco.city']));
    }

    public function test_legacy_detail_tab_opens_the_content_tab(): void
    {
        $user = User::factory()->admin()->create(['locale' => 'it']);
        $site = $user->ownedSites()->create([
            'name' => 'Test site',
            'allowed_domains' => 'example.com',
        ]);

        $this->actingAs($user)->get(route('sites.show', [
            'site' => $site->public_key,
            'range' => '7d',
            'tab' => 'detail',
        ]))->assertOk()->assertInertia(fn (Assert $page) => $page->where('tab', 'content'));

        $this->actingAs($user)->get(route('sites.show', [
            'site' => $site->public_key,
            'analytics' => 'detail',
        ]))->assertOk()->assertInertia(fn (Assert $page) => $page->where('tab', 'content'));
    }

    public function test_datatable_applies_utm_source_filter_from_post_body(): void
    {
        $user = User::factory()->admin()->create();
        $site = $user->ownedSites()->create([
            'name' => 'Filtered site',
            'allowed_domains' => 'example.com',
        ]);

        PageView::factory()->create([
            'site_id' => $site->id,
            'visitor_id' => 'v1',
            'utm_source' => 'cernusco.city',
            'browser' => 'Chrome',
            'created_at' => now()->subDay(),
        ]);
        PageView::factory()->create([
            'site_id' => $site->id,
            'visitor_id' => 'v2',
            'utm_source' => 'other-source',
            'browser' => 'Firefox',
            'created_at' => now()->subDay(),
        ]);

        $response = $this->actingAs($user)->postJson(route('sites.stats.datatables', $site->public_key), [
            'type' => 'browser',
            'range' => '7d',
            'draw' => 1,
            'start' => 0,
            'length' => 10,
            'filter_utm_source' => 'cernusco.city',
        ]);

        $response->assertOk();
        $response->assertJsonPath('recordsTotal', 1);
        $response->assertJsonPath('data.0.name', 'Chrome');
        $response->assertJsonPath('data.0.pageviews', 1);
    }

    public function test_datatable_applies_asn_filter_from_post_body(): void
    {
        $user = User::factory()->admin()->create();
        $site = $user->ownedSites()->create([
            'name' => 'Filtered site',
            'allowed_domains' => 'example.com',
        ]);

        PageView::factory()->create([
            'site_id' => $site->id,
            'visitor_id' => 'v1',
            'asn' => 15169,
            'as_organization' => 'Google LLC',
            'browser' => 'Chrome',
            'created_at' => now()->subDay(),
        ]);
        PageView::factory()->create([
            'site_id' => $site->id,
            'visitor_id' => 'v2',
            'asn' => 13335,
            'as_organization' => 'Cloudflare, Inc.',
            'browser' => 'Firefox',
            'created_at' => now()->subDay(),
        ]);

        $response = $this->actingAs($user)->postJson(route('sites.stats.datatables', $site->public_key), [
            'type' => 'browser',
            'range' => '7d',
            'draw' => 1,
            'start' => 0,
            'length' => 10,
            'filter_asn' => '15169',
        ]);

        $response->assertOk();
        $response->assertJsonPath('recordsTotal', 1);
        $response->assertJsonPath('data.0.name', 'Chrome');
    }

    public function test_datatable_applies_language_filter_from_post_body(): void
    {
        $user = User::factory()->admin()->create();
        $site = $user->ownedSites()->create([
            'name' => 'Filtered site',
            'allowed_domains' => 'example.com',
        ]);

        PageView::factory()->create([
            'site_id' => $site->id,
            'visitor_id' => 'v1',
            'browser_language' => 'it-IT',
            'browser' => 'Chrome',
            'created_at' => now()->subDay(),
        ]);
        PageView::factory()->create([
            'site_id' => $site->id,
            'visitor_id' => 'v2',
            'browser_language' => 'en-US',
            'browser' => 'Firefox',
            'created_at' => now()->subDay(),
        ]);

        $response = $this->actingAs($user)->postJson(route('sites.stats.datatables', $site->public_key), [
            'type' => 'browser',
            'range' => '7d',
            'draw' => 1,
            'start' => 0,
            'length' => 10,
            'filter_language' => 'it-IT',
        ]);

        $response->assertOk();
        $response->assertJsonPath('recordsTotal', 1);
        $response->assertJsonPath('data.0.name', 'Chrome');
    }

    public function test_site_page_reads_the_asn_filter(): void
    {
        $user = User::factory()->admin()->create(['locale' => 'it']);
        $site = $user->ownedSites()->create([
            'name' => 'Test site',
            'allowed_domains' => 'example.com',
        ]);

        $this->actingAs($user)->get(route('sites.show', [
            'site' => $site->public_key,
            'range' => '7d',
            'filter_asn' => '15169',
        ]))->assertOk()->assertInertia(fn (Assert $page) => $page->where('filters.filter_asn', '15169'));
    }

    public function test_site_page_reads_the_visitor_context_filters(): void
    {
        $user = User::factory()->admin()->create(['locale' => 'it']);
        $site = $user->ownedSites()->create([
            'name' => 'Test site',
            'allowed_domains' => 'example.com',
        ]);

        $this->actingAs($user)->get(route('sites.show', [
            'site' => $site->public_key,
            'range' => '7d',
            'filter_language' => 'it-IT',
            'filter_gclid' => 'removed-in-2026',
        ]))->assertOk()->assertInertia(fn (Assert $page) => $page->where('filters', ['filter_language' => 'it-IT']));
    }

    public function test_site_page_speaks_english_for_en_locale(): void
    {
        $user = User::factory()->admin()->create(['locale' => 'en']);
        $site = $user->ownedSites()->create([
            'name' => 'Test site',
            'allowed_domains' => 'example.com',
        ]);

        $response = $this->actingAs($user)->get(route('sites.show', [
            'site' => $site->public_key,
            'range' => '7d',
            'tab' => 'content',
        ]));

        $response->assertOk();
        $response->assertSee('<html lang="en">', false);
        $response->assertInertia(fn (Assert $page) => $page->where('locale', 'en'));
    }

    public function test_filter_options_returns_language_values(): void
    {
        $user = User::factory()->admin()->create();
        $site = $user->ownedSites()->create([
            'name' => 'Test site',
            'allowed_domains' => 'example.com',
        ]);

        PageView::factory()->create([
            'site_id' => $site->id,
            'browser_language' => 'it-IT',
            'created_at' => now()->subDay(),
        ]);

        $response = $this->actingAs($user)->getJson(route('sites.stats.filter-options', [
            'site' => $site->public_key,
            'type' => 'language',
            'range' => '7d',
        ]));

        $response->assertOk();
        $response->assertJsonFragment(['value' => 'it-IT', 'text' => 'it-IT']);
    }

    public function test_datatable_applies_search_query_filter_from_post_body(): void
    {
        $user = User::factory()->admin()->create();
        $site = $user->ownedSites()->create([
            'name' => 'Filtered site',
            'allowed_domains' => 'example.com',
        ]);

        PageView::factory()->create([
            'site_id' => $site->id,
            'visitor_id' => 'v1',
            'search_query' => 'ristoranti milano',
            'browser' => 'Chrome',
            'created_at' => now()->subDay(),
        ]);
        PageView::factory()->create([
            'site_id' => $site->id,
            'visitor_id' => 'v2',
            'search_query' => 'hotel roma',
            'browser' => 'Firefox',
            'created_at' => now()->subDay(),
        ]);

        $response = $this->actingAs($user)->postJson(route('sites.stats.datatables', $site->public_key), [
            'type' => 'browser',
            'range' => '7d',
            'draw' => 1,
            'start' => 0,
            'length' => 10,
            'filter_q' => 'ristoranti milano',
        ]);

        $response->assertOk();
        $response->assertJsonPath('recordsTotal', 1);
        $response->assertJsonPath('data.0.name', 'Chrome');
    }

    public function test_site_page_reads_the_search_query_filter(): void
    {
        $user = User::factory()->admin()->create(['locale' => 'it']);
        $site = $user->ownedSites()->create([
            'name' => 'Test site',
            'allowed_domains' => 'example.com',
        ]);

        $this->actingAs($user)->get(route('sites.show', [
            'site' => $site->public_key,
            'range' => '7d',
            'filter_q' => 'ristoranti milano',
        ]))->assertOk()->assertInertia(fn (Assert $page) => $page->where('filters.filter_q', 'ristoranti milano'));
    }

    public function test_datatable_applies_visitor_id_filter_from_post_body(): void
    {
        $user = User::factory()->admin()->create();
        $site = $user->ownedSites()->create([
            'name' => 'Filtered site',
            'allowed_domains' => 'example.com',
        ]);

        PageView::factory()->create([
            'site_id' => $site->id,
            'visitor_id' => 'visitor-abc',
            'browser' => 'Chrome',
            'created_at' => now()->subDay(),
        ]);
        PageView::factory()->create([
            'site_id' => $site->id,
            'visitor_id' => 'visitor-xyz',
            'browser' => 'Firefox',
            'created_at' => now()->subDay(),
        ]);

        $response = $this->actingAs($user)->postJson(route('sites.stats.datatables', $site->public_key), [
            'type' => 'browser',
            'range' => '7d',
            'draw' => 1,
            'start' => 0,
            'length' => 10,
            'filter_visitor_id' => 'visitor-abc',
        ]);

        $response->assertOk();
        $response->assertJsonPath('recordsTotal', 1);
        $response->assertJsonPath('data.0.name', 'Chrome');
    }

    public function test_site_page_reads_the_visitor_id_filter(): void
    {
        $user = User::factory()->admin()->create(['locale' => 'it']);
        $site = $user->ownedSites()->create([
            'name' => 'Test site',
            'allowed_domains' => 'example.com',
        ]);

        $this->actingAs($user)->get(route('sites.show', [
            'site' => $site->public_key,
            'range' => '7d',
            'filter_visitor_id' => 'visitor-abc',
        ]))->assertOk()->assertInertia(fn (Assert $page) => $page->where('filters.filter_visitor_id', 'visitor-abc'));
    }

    public function test_filter_options_returns_visitor_id_values(): void
    {
        $user = User::factory()->admin()->create();
        $site = $user->ownedSites()->create([
            'name' => 'Test site',
            'allowed_domains' => 'example.com',
        ]);

        PageView::factory()->create([
            'site_id' => $site->id,
            'visitor_id' => 'visitor-abc',
            'created_at' => now()->subDay(),
        ]);

        $response = $this->actingAs($user)->getJson(route('sites.stats.filter-options', [
            'site' => $site->public_key,
            'type' => 'visitor_id',
            'range' => '7d',
        ]));

        $response->assertOk();
        $response->assertJsonFragment(['value' => 'visitor-abc', 'text' => 'visitor-abc']);
    }
}
