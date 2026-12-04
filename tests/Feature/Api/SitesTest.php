<?php

namespace Tests\Feature\Api;

use App\Api\TokenAbility;
use App\Models\PageView;
use App\Models\Site;
use App\Models\User;

class SitesTest extends ApiTestCase
{
    public function test_an_administrator_lists_every_site_with_its_snippet(): void
    {
        $admin = $this->token();
        $site = $this->site($admin, 'Zebra');
        $this->site($admin, 'Alpha');

        $this->getJson('/api/v1/sites')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.name', 'Alpha')
            ->assertJsonPath('data.1.key', $site->public_key)
            ->assertJsonPath('data.1.allowed_domains', ['zebra.example'])
            ->assertJsonPath('data.1.tracking.script_url', url('/i/'.$site->public_key.'.js'))
            ->assertJsonPath('data.1.links.self', route('api.v1.sites.show', $site->public_key))
            ->assertJsonStructure(['data' => [['key', 'name', 'allowed_domains', 'tracking' => ['script_url', 'snippet'], 'created_at', 'links']], 'links', 'meta' => ['current_page', 'total']]);

        $this->getJson('/api/v1/sites?search=zeb')->assertJsonCount(1, 'data')->assertJsonPath('data.0.name', 'Zebra');
    }

    public function test_a_base_user_sees_only_the_sites_assigned_to_them(): void
    {
        $admin = User::factory()->admin()->create();
        $visible = $this->site($admin, 'Visible');
        $hidden = $this->site($admin, 'Hidden');
        $user = User::factory()->base()->create();
        $visible->assignedUsers()->syncWithoutDetaching([$user->id]);

        $this->token($user);

        $this->getJson('/api/v1/sites')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.name', 'Visible');
        $this->getJson("/api/v1/sites/{$visible->public_key}")->assertOk();
        $this->getJson("/api/v1/sites/{$hidden->public_key}")->assertForbidden();
        $this->getJson('/api/v1/sites/'.fake()->uuid())->assertNotFound();
    }

    public function test_an_administrator_adds_changes_and_deletes_a_site(): void
    {
        $this->token(abilities: [TokenAbility::StatsRead, TokenAbility::SitesWrite]);

        $created = $this->postJson('/api/v1/sites', ['name' => 'Docs', 'allowed_domains' => ['docs.example', ' www.docs.example ']])
            ->assertCreated()
            ->assertJsonPath('data.name', 'Docs')
            ->assertJsonPath('data.allowed_domains', ['docs.example', 'www.docs.example']);
        $key = $created->json('data.key');

        $this->patchJson("/api/v1/sites/{$key}", ['name' => 'Documentation'])
            ->assertOk()
            ->assertJsonPath('data.name', 'Documentation')
            ->assertJsonPath('data.allowed_domains', ['docs.example', 'www.docs.example']);

        $this->putJson("/api/v1/sites/{$key}", ['name' => 'Docs'])->assertUnprocessable()->assertJsonValidationErrors('allowed_domains');
        $this->putJson("/api/v1/sites/{$key}", ['name' => 'Docs', 'allowed_domains' => 'docs.example'])->assertOk();

        PageView::factory()->create(['site_id' => Site::query()->where('public_key', $key)->value('id')]);
        $this->deleteJson("/api/v1/sites/{$key}")->assertNoContent();

        $this->assertDatabaseMissing('sites', ['public_key' => $key]);
        $this->assertDatabaseCount('page_views', 0);
    }

    public function test_a_site_needs_a_name_and_allowed_domains(): void
    {
        $this->token(abilities: [TokenAbility::SitesWrite]);

        $this->postJson('/api/v1/sites', ['name' => '', 'allowed_domains' => '  '])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'allowed_domains']);

        $this->postJson('/api/v1/sites', ['name' => 'Ok', 'allowed_domains' => []])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('allowed_domains');
    }

    public function test_a_base_user_cannot_manage_sites_even_with_the_ability(): void
    {
        $admin = User::factory()->admin()->create();
        $site = $this->site($admin);
        $user = User::factory()->base()->create();
        $site->assignedUsers()->syncWithoutDetaching([$user->id]);
        $this->token($user, [TokenAbility::StatsRead, TokenAbility::SitesWrite]);

        $this->postJson('/api/v1/sites', ['name' => 'Mine', 'allowed_domains' => 'mine.example'])->assertForbidden();
        $this->patchJson("/api/v1/sites/{$site->public_key}", ['name' => 'Renamed'])->assertForbidden();
        $this->deleteJson("/api/v1/sites/{$site->public_key}")->assertForbidden();
        $this->assertSame('Blog', $site->fresh()->name);
    }
}
