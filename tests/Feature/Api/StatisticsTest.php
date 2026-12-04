<?php

namespace Tests\Feature\Api;

use App\Api\Breakdowns;
use App\Models\OutboundClick;
use App\Models\PageView;
use App\Models\Site;
use App\Models\TrackingEvent;
use App\Models\User;
use PHPUnit\Framework\Attributes\DataProvider;

class StatisticsTest extends ApiTestCase
{
    private Site $site;

    protected function setUp(): void
    {
        parent::setUp();

        $user = $this->token();
        $this->site = $this->site($user);

        $defaults = ['site_id' => $this->site->id, 'is_bot' => false, 'search_query' => null, 'utm_source' => null, 'asn' => null, 'as_organization' => null];
        PageView::factory()->create([...$defaults, 'visitor_id' => 'v-1', 'path' => '/pricing', 'referrer_source' => 'google', 'country_code' => 'IT', 'device_type' => 'mobile', 'asn' => 3269, 'as_organization' => 'Telecom Italia S.p.A.', 'utm_source' => 'newsletter', 'duration_seconds' => 40, 'created_at' => now()->subDays(1)]);
        PageView::factory()->create([...$defaults, 'visitor_id' => 'v-1', 'path' => '/', 'referrer_source' => 'google', 'country_code' => 'IT', 'device_type' => 'mobile', 'duration_seconds' => 20, 'created_at' => now()->subDays(1)]);
        PageView::factory()->create([...$defaults, 'visitor_id' => 'v-2', 'path' => '/pricing', 'referrer_source' => 'direct', 'country_code' => 'DE', 'device_type' => 'desktop', 'duration_seconds' => 60, 'created_at' => now()->subDays(2)]);
        PageView::factory()->create([...$defaults, 'visitor_id' => 'bot-1', 'path' => '/robots', 'referrer_source' => 'direct', 'country_code' => 'US', 'device_type' => 'desktop', 'is_bot' => true, 'duration_seconds' => null, 'created_at' => now()->subDays(2)]);
        // Before the period, and long ago.
        PageView::factory()->create([...$defaults, 'visitor_id' => 'v-3', 'path' => '/', 'referrer_source' => 'bing', 'created_at' => now()->subDays(10)]);
        PageView::factory()->create([...$defaults, 'visitor_id' => 'v-4', 'path' => '/old', 'created_at' => now()->subDays(60)]);

        TrackingEvent::factory()->create(['site_id' => $this->site->id, 'visitor_id' => 'v-1', 'name' => 'signup', 'path' => '/pricing', 'properties' => ['plan' => 'pro'], 'created_at' => now()->subDay()]);
        TrackingEvent::factory()->create(['site_id' => $this->site->id, 'visitor_id' => 'v-2', 'name' => 'signup', 'path' => '/pricing', 'properties' => null, 'created_at' => now()->subDays(2)]);
        OutboundClick::factory()->create(['site_id' => $this->site->id, 'visitor_id' => 'v-1', 'target_url' => 'https://github.com/andreapollastri/indiestats', 'referrer_source' => 'google', 'created_at' => now()->subDay()]);
    }

    private function url(string $path, array $query = []): string
    {
        return "/api/v1/sites/{$this->site->public_key}/{$path}".($query === [] ? '' : '?'.http_build_query($query));
    }

    public function test_the_summary_has_totals_the_period_before_and_the_trend(): void
    {
        $this->getJson($this->url('summary'))
            ->assertOk()
            ->assertJsonPath('meta.site', $this->site->public_key)
            ->assertJsonPath('meta.range', '7d')
            ->assertJsonPath('meta.from', now()->subDays(7)->toDateString())
            ->assertJsonPath('meta.to', now()->toDateString())
            ->assertJsonPath('meta.timezone', 'UTC')
            ->assertJsonPath('data.totals.visitors', 3)
            ->assertJsonPath('data.totals.pageviews', 4)
            ->assertJsonPath('data.totals.avg_duration_seconds', 40)
            ->assertJsonPath('data.totals.outbound_clicks', 1)
            ->assertJsonPath('data.totals.outbound_rate', 25)
            ->assertJsonPath('data.previous.totals.pageviews', 1)
            ->assertJsonPath('data.granularity', 'day')
            ->assertJsonCount(8, 'data.series');

        $this->getJson($this->url('summary', ['compare' => 0]))->assertJsonPath('data.previous', null);
    }

    public function test_filters_narrow_the_figures(): void
    {
        $this->getJson($this->url('summary', ['filter' => ['country' => 'IT', 'device' => 'mobile']]))
            ->assertOk()
            ->assertJsonPath('meta.filters', ['device' => 'mobile', 'country' => 'IT'])
            ->assertJsonPath('data.totals.visitors', 1)
            ->assertJsonPath('data.totals.pageviews', 2);

        $this->getJson($this->url('summary', ['filter' => ['is_bot' => '0']]))->assertJsonPath('data.totals.pageviews', 3);
        $this->getJson($this->url('summary', ['filter' => ['asn' => 'x']]))->assertUnprocessable()->assertJsonValidationErrors('filter.asn');
    }

    public function test_a_custom_period_and_a_single_day(): void
    {
        $from = now()->subDays(12)->toDateString();
        $to = now()->subDays(8)->toDateString();

        $this->getJson($this->url('summary', ['from' => $from, 'to' => $to]))
            ->assertOk()
            ->assertJsonPath('meta.range', 'custom')
            ->assertJsonPath('meta.from', $from)
            ->assertJsonPath('meta.to', $to)
            ->assertJsonPath('data.totals.pageviews', 1)
            ->assertJsonCount(5, 'data.series');

        $this->getJson($this->url('timeseries', ['range' => 'yesterday']))
            ->assertOk()
            ->assertJsonPath('meta.granularity', 'hour')
            ->assertJsonCount(24, 'data');
    }

    public function test_a_period_that_makes_no_sense_is_refused(): void
    {
        $this->getJson($this->url('summary', ['range' => 'forever']))->assertUnprocessable()->assertJsonValidationErrors('range');
        $this->getJson($this->url('summary', ['from' => '2026-05-10']))->assertUnprocessable()->assertJsonValidationErrors('to');
        $this->getJson($this->url('summary', ['from' => '2026-05-10', 'to' => '2026-05-01']))->assertUnprocessable()->assertJsonValidationErrors('to');
        $this->getJson($this->url('summary', ['from' => '2020-01-01', 'to' => '2026-01-01']))->assertUnprocessable()->assertJsonValidationErrors('from');
    }

    public function test_breakdowns_by_page_are_sorted_searched_and_paginated(): void
    {
        $this->getJson($this->url('breakdowns/pages'))
            ->assertOk()
            ->assertJsonPath('meta.dimension', 'pages')
            ->assertJsonPath('meta.total', 3)
            ->assertJsonPath('data.0', ['value' => '/pricing', 'pageviews' => 2, 'visitors' => 2]);

        $this->getJson($this->url('breakdowns/pages', ['sort' => 'value', 'direction' => 'asc', 'per_page' => 2]))
            ->assertJsonPath('data.0.value', '/')
            ->assertJsonPath('data.1.value', '/pricing')
            ->assertJsonPath('meta.last_page', 2);

        $this->getJson($this->url('breakdowns/pages', ['page' => 2, 'per_page' => 2, 'sort' => 'value', 'direction' => 'asc']))->assertJsonPath('data.0.value', '/robots');
        $this->getJson($this->url('breakdowns/pages', ['search' => 'pric']))->assertJsonCount(1, 'data')->assertJsonPath('meta.total', 1)->assertJsonPath('meta.unfiltered_total', 3);
        $this->getJson($this->url('breakdowns/pages', ['sort' => 'count']))->assertUnprocessable();
        $this->getJson($this->url('breakdowns/pages', ['per_page' => 500]))->assertUnprocessable();
    }

    public function test_breakdowns_carry_readable_labels(): void
    {
        $this->getJson($this->url('breakdowns/countries'))->assertJsonPath('data.0', ['value' => 'IT', 'label' => 'Italy', 'pageviews' => 2, 'visitors' => 1]);
        $this->getJson($this->url('breakdowns/visitor_types'))->assertJsonPath('data.1.value', 'bot')->assertJsonPath('data.1.pageviews', 1);
        $this->getJson($this->url('breakdowns/networks'))->assertJsonPath('data.0.value', 3269)->assertJsonPath('data.0.organization', 'Telecom Italia S.p.A.');
        $this->getJson($this->url('breakdowns/outbound_links'))->assertJsonPath('data.0', ['value' => 'https://github.com/andreapollastri/indiestats', 'source' => 'google', 'pageviews' => 1, 'visitors' => 1]);
        $this->getJson($this->url('breakdowns/events'))->assertJsonPath('data.0', ['value' => 'signup', 'count' => 2, 'visitors' => 2]);
        $this->getJson($this->url('breakdowns/utm_sources'))->assertJsonPath('data.0.value', 'newsletter');
        $this->getJson($this->url('breakdowns/nothing'))->assertNotFound();
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function dimensions(): array
    {
        return array_combine(Breakdowns::names(), array_map(fn (string $name): array => [$name], Breakdowns::names()));
    }

    #[DataProvider('dimensions')]
    public function test_every_breakdown_answers(string $dimension): void
    {
        $this->getJson($this->url("breakdowns/{$dimension}", ['range' => '30d']))
            ->assertOk()
            ->assertJsonStructure(['data', 'meta' => ['dimension', 'current_page', 'per_page', 'total', 'last_page', 'range', 'from', 'to', 'filters']]);
    }

    public function test_events_are_listed_newest_first_with_their_properties(): void
    {
        $this->getJson($this->url('events'))
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.name', 'signup')
            ->assertJsonPath('data.0.visitor_id', 'v-1')
            ->assertJsonPath('data.0.properties', ['plan' => 'pro'])
            ->assertJsonPath('data.1.properties', []);
    }

    public function test_countries_realtime_and_filter_options(): void
    {
        $this->getJson($this->url('countries'))->assertOk()->assertJsonPath('data.0', ['code' => 'IT', 'label' => 'Italy', 'pageviews' => 2, 'visitors' => 1]);

        PageView::factory()->create(['site_id' => $this->site->id, 'visitor_id' => 'live', 'path' => '/now', 'country_code' => 'FR', 'is_bot' => false, 'created_at' => now()->subMinute()]);
        $this->getJson($this->url('realtime'))
            ->assertOk()
            ->assertJsonPath('data.active_visitors', 1)
            ->assertJsonPath('data.recent.0.path', '/now')
            ->assertJsonPath('data.recent.0.country', 'FR')
            ->assertJsonCount(30, 'data.series');

        $this->getJson($this->url('filter-options/source'))->assertOk()->assertJsonFragment(['value' => 'google']);
        $this->getJson($this->url('filter-options/source', ['q' => 'goo']))->assertJsonCount(1, 'data');
        $this->getJson($this->url('filter-options/password'))->assertNotFound();
    }

    public function test_a_base_user_reads_only_their_sites(): void
    {
        $this->token(User::factory()->base()->create(['locale' => 'en']));

        $this->getJson($this->url('summary'))->assertForbidden();
        $this->getJson($this->url('breakdowns/pages'))->assertForbidden();
        $this->getJson($this->url('realtime'))->assertForbidden();
    }
}
