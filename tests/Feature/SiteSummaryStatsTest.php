<?php

namespace Tests\Feature;

use App\Models\PageView;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SiteSummaryStatsTest extends TestCase
{
    use RefreshDatabase;

    public function test_site_summary_carries_totals_previous_period_and_trend(): void
    {
        $user = User::factory()->admin()->create(['locale' => 'it', 'timezone' => 'UTC']);
        $site = $user->ownedSites()->create([
            'name' => 'Test site',
            'allowed_domains' => 'example.com',
        ]);

        PageView::factory()->count(4)->create(['site_id' => $site->id, 'visitor_id' => 'v-1', 'created_at' => now()->subDays(2), 'duration_seconds' => 30]);
        PageView::factory()->count(2)->create(['site_id' => $site->id, 'visitor_id' => 'v-2', 'created_at' => now()->subDays(3), 'duration_seconds' => 90]);
        PageView::factory()->create(['site_id' => $site->id, 'visitor_id' => 'v-3', 'created_at' => now()->subDays(12)]);

        $response = $this->actingAs($user)->get(route('sites.show', [
            'site' => $site->public_key,
            'range' => '7d',
        ]));

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('sites/show')
            ->where('range', '7d')
            ->where('summary.granularity', 'day')
            ->where('summary.totals.visitors', 2)
            ->where('summary.totals.pageviews', 6)
            ->where('summary.totals.avg_duration_seconds', 50)
            ->where('summary.totals.pages_per_visitor', 3)
            ->where('summary.previous.totals.pageviews', 1)
            ->where('summary.previous.period.to', now()->subDays(8)->toDateString())
            ->has('summary.series', 8));
    }

    public function test_a_single_day_is_shown_hour_by_hour(): void
    {
        $user = User::factory()->admin()->create(['timezone' => 'Europe/Rome']);
        $site = $user->ownedSites()->create(['name' => 'Test site', 'allowed_domains' => 'example.com']);

        $this->actingAs($user)->get(route('sites.show', ['site' => $site->public_key, 'range' => 'yesterday']))
            ->assertInertia(fn (Assert $page) => $page
                ->where('range', 'yesterday')
                ->where('summary.granularity', 'hour')
                ->has('summary.series', 24));
    }

    public function test_switching_tab_reloads_the_tab_alone(): void
    {
        $user = User::factory()->admin()->create();
        $site = $user->ownedSites()->create(['name' => 'Test site', 'allowed_domains' => 'example.com']);

        $this->actingAs($user)->get(route('sites.show', ['site' => $site->public_key]))
            ->assertInertia(fn (Assert $page) => $page
                ->reloadOnly(['tab'], fn (Assert $reload) => $reload->where('tab', 'summary')->missing('summary')));
    }
}
