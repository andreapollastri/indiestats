<?php

namespace Tests\Feature;

use App\Models\PageView;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SiteIndexTest extends TestCase
{
    use RefreshDatabase;

    public function test_sites_index_lists_the_sites_with_their_snippet_for_admin(): void
    {
        $user = User::factory()->admin()->create();

        $site = $user->ownedSites()->create([
            'name' => 'Blog demo',
            'allowed_domains' => 'example.com',
        ]);

        $response = $this->actingAs($user)->get(route('sites.index'));

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('sites/index')
            ->where('canManageSites', true)
            ->has('sites', 1)
            ->where('sites.0.name', 'Blog demo')
            ->where('sites.0.key', $site->public_key)
            ->where('sites.0.allowed_domains', 'example.com')
            ->where('sites.0.last_seen_at', null)
            ->where('sites.0.embed_code', fn (string $code): bool => str_contains($code, '/i/'.$site->public_key.'.js'))
            ->where('siteCreated', null));
    }

    public function test_sites_index_lists_sites_alphabetically(): void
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

        $response = $this->actingAs($user)->get(route('sites.index'));

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->where('sites.0.name', 'alpha blog')
            ->where('sites.1.name', 'Middle Site')
            ->where('sites.2.name', 'Zebra Analytics')
            // The sidebar lists them in the same order.
            ->where('sites', fn ($sites) => collect($sites)->pluck('name')->all() === ['alpha blog', 'Middle Site', 'Zebra Analytics']));
    }

    public function test_sites_index_tells_when_each_site_last_received_data(): void
    {
        $user = User::factory()->admin()->create();
        $site = $user->ownedSites()->create(['name' => 'Blog', 'allowed_domains' => 'example.com']);

        PageView::factory()->create(['site_id' => $site->id, 'created_at' => now()->subHours(3)]);
        PageView::factory()->create(['site_id' => $site->id, 'created_at' => now()->subMinutes(5)]);

        $this->actingAs($user)->get(route('sites.index'))
            ->assertInertia(fn (Assert $page) => $page->where('sites.0.last_seen_at', now()->subMinutes(5)->utc()->startOfSecond()->toIso8601String()));
    }

    public function test_base_user_sees_only_assigned_sites_and_cannot_manage_them(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->create();
        $visible = $admin->ownedSites()->create(['name' => 'Visible', 'allowed_domains' => 'visible.test']);
        $admin->ownedSites()->create(['name' => 'Hidden', 'allowed_domains' => 'hidden.test']);
        $visible->assignedUsers()->syncWithoutDetaching([$user->id]);

        $this->actingAs($user)->get(route('sites.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('canManageSites', false)
                ->has('sites', 1)
                ->where('sites.0.name', 'Visible'));
    }

    public function test_creating_site_shows_embed_code_and_instructions(): void
    {
        $user = User::factory()->admin()->create();

        $response = $this->actingAs($user)->post(route('sites.store'), [
            'name' => 'Blog demo',
            'allowed_domains' => 'example.com',
        ]);

        $response->assertRedirect(route('sites.index'));
        $response->assertSessionHas('success');
        $response->assertSessionHas('site_created');

        $followUp = $this->actingAs($user)->get(route('sites.index'));

        $followUp->assertOk();
        $followUp->assertInertia(fn (Assert $page) => $page
            ->where('siteCreated.name', 'Blog demo')
            ->where('siteCreated.embed_code', fn (string $code): bool => str_contains($code, 'script async src'))
            ->has('siteCreated.key')
            ->has('siteCreated.stats_url'));
    }

    public function test_sites_index_shows_empty_state_without_sites(): void
    {
        $user = User::factory()->admin()->create();

        $response = $this->actingAs($user)->get(route('sites.index'));

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page->has('sites', 0)->where('canManageSites', true));
    }

    public function test_create_site_validation_errors_return_to_the_form(): void
    {
        $user = User::factory()->admin()->create();

        $response = $this->actingAs($user)->from(route('sites.index'))->post(route('sites.store'), [
            'name' => '',
            'allowed_domains' => '',
        ]);

        $response->assertRedirect(route('sites.index'));
        $response->assertSessionHasErrors(['name', 'allowed_domains']);
        $this->assertDatabaseCount('sites', 0);
    }

    public function test_base_user_cannot_create_a_site(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('sites.store'), [
            'name' => 'Mine',
            'allowed_domains' => 'mine.test',
        ])->assertForbidden();
    }
}
