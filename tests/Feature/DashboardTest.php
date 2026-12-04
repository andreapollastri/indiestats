<?php

namespace Tests\Feature;

use App\Models\PageView;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_the_login_page()
    {
        $response = $this->get(route('dashboard'));
        $response->assertRedirect(route('login'));
    }

    public function test_authenticated_users_can_visit_the_dashboard()
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $response = $this->get(route('dashboard'));
        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('dashboard')
            ->where('range', '7d')
            ->has('sites', 0)
            ->where('canManageSites', false));
    }

    public function test_dashboard_ok_with_one_site(): void
    {
        $user = User::factory()->admin()->create();
        $user->ownedSites()->create([
            'name' => 'Test site',
            'allowed_domains' => 'example.com',
        ]);
        $this->actingAs($user);

        $response = $this->get(route('dashboard'));
        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('dashboard')
            ->has('sites', 1)
            ->where('sites.0.name', 'Test site')
            ->has('sites.0.totals', fn (Assert $totals) => $totals->where('visitors', 0)->where('pageviews', 0)->etc())
            ->has('sites.0.series', 8)
            ->has('sites.0.previous'));
    }

    public function test_dashboard_compares_with_the_period_before(): void
    {
        $user = User::factory()->admin()->create(['timezone' => 'UTC']);
        $site = $user->ownedSites()->create(['name' => 'Blog', 'allowed_domains' => 'example.com']);

        PageView::factory()->count(3)->create(['site_id' => $site->id, 'created_at' => now()->subDay()]);
        PageView::factory()->count(2)->create(['site_id' => $site->id, 'created_at' => now()->subDays(10)]);

        $this->actingAs($user)->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('sites.0.totals.pageviews', 3)
                ->where('sites.0.previous.pageviews', 2));
    }

    public function test_dashboard_accepts_a_custom_period(): void
    {
        $user = User::factory()->admin()->create(['timezone' => 'UTC']);
        $user->ownedSites()->create(['name' => 'Blog', 'allowed_domains' => 'example.com']);
        $from = now()->subDays(20)->toDateString();
        $to = now()->subDays(11)->toDateString();

        $this->actingAs($user)->get(route('dashboard', ['range' => 'custom', 'from' => $from, 'to' => $to]))
            ->assertInertia(fn (Assert $page) => $page
                ->where('range', 'custom')
                ->where('period.from', $from)
                ->where('period.to', $to)
                ->has('sites.0.series', 10));
    }

    public function test_an_invalid_custom_period_falls_back_to_seven_days(): void
    {
        $user = User::factory()->admin()->create(['timezone' => 'UTC']);

        $this->actingAs($user)->get(route('dashboard', ['range' => 'custom', 'from' => '2026-02-31', 'to' => '2026-01-01']))
            ->assertInertia(fn (Assert $page) => $page->where('range', '7d'));
    }

    public function test_dashboard_lists_sites_alphabetically(): void
    {
        $user = User::factory()->admin()->create();
        $user->ownedSites()->create([
            'name' => 'Zebra Analytics',
            'allowed_domains' => 'zebra.test',
        ]);
        $user->ownedSites()->create([
            'name' => 'alpha blog',
            'allowed_domains' => 'alpha.test',
        ]);
        $user->ownedSites()->create([
            'name' => 'Middle Site',
            'allowed_domains' => 'middle.test',
        ]);
        $this->actingAs($user);

        $response = $this->get(route('dashboard'));
        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->where('sites.0.name', 'alpha blog')
            ->where('sites.1.name', 'Middle Site')
            ->where('sites.2.name', 'Zebra Analytics'));
    }
}
