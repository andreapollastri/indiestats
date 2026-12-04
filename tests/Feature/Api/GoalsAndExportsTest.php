<?php

namespace Tests\Feature\Api;

use App\Api\TokenAbility;
use App\Jobs\GenerateSiteAnalyticsExportJob;
use App\Models\SiteExport;
use App\Models\TrackingEvent;
use App\Models\User;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;

class GoalsAndExportsTest extends ApiTestCase
{
    public function test_goals_are_listed_with_their_conversions_added_and_deleted(): void
    {
        $user = $this->token(abilities: [TokenAbility::StatsRead, TokenAbility::SitesWrite]);
        $site = $this->site($user);
        TrackingEvent::factory()->count(3)->create(['site_id' => $site->id, 'name' => 'signup', 'visitor_id' => 'v-1', 'created_at' => now()->subDay()]);

        $id = $this->postJson("/api/v1/sites/{$site->public_key}/goals", ['label' => 'Signups', 'event_name' => ' signup '])
            ->assertCreated()
            ->assertJsonPath('data.event_name', 'signup')
            ->json('data.id');

        $this->postJson("/api/v1/sites/{$site->public_key}/goals", ['label' => 'Again', 'event_name' => 'signup'])->assertUnprocessable()->assertJsonValidationErrors('event_name');

        $this->getJson("/api/v1/sites/{$site->public_key}/goals")
            ->assertOk()
            ->assertJsonPath('data.0', ['id' => $id, 'label' => 'Signups', 'event_name' => 'signup', 'conversions' => 3, 'visitors' => 1]);

        $this->deleteJson("/api/v1/sites/{$site->public_key}/goals/{$id}")->assertNoContent();
        $this->assertDatabaseCount('goals', 0);
        $this->assertDatabaseCount('tracking_events', 0);
    }

    public function test_a_goal_of_another_site_is_not_found(): void
    {
        $user = $this->token(abilities: [TokenAbility::SitesWrite]);
        $site = $this->site($user, 'One');
        $other = $this->site($user, 'Two');
        $goal = $other->goals()->create(['label' => 'X', 'event_name' => 'x']);

        $this->deleteJson("/api/v1/sites/{$site->public_key}/goals/{$goal->id}")->assertNotFound();
        $this->assertNotNull($goal->fresh());
    }

    public function test_an_export_is_queued_followed_and_downloaded(): void
    {
        Queue::fake();
        $user = $this->token(abilities: [TokenAbility::ExportsWrite]);
        $site = $this->site($user);

        $response = $this->postJson("/api/v1/sites/{$site->public_key}/exports", ['from' => '2026-11-01', 'to' => '2026-11-30', 'filter' => ['source' => 'google']])
            ->assertAccepted()
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.range', 'custom')
            ->assertJsonPath('data.from', '2026-11-01')
            ->assertJsonPath('data.to', '2026-11-30')
            ->assertJsonPath('data.filters', ['source' => 'google'])
            ->assertJsonPath('data.links.download', null);

        Queue::assertPushed(GenerateSiteAnalyticsExportJob::class);
        $export = SiteExport::query()->sole();
        $this->assertSame($response->json('data.id'), $export->uuid);

        $this->getJson($response->json('data.links.self'))->assertOk()->assertJsonPath('data.status', 'pending');
        $this->get("/api/v1/sites/{$site->public_key}/exports/{$export->uuid}/download")->assertNotFound();

        Storage::fake('local');
        Storage::disk('local')->put('exports/file.xlsx', 'xlsx');
        $export->update(['status' => SiteExport::STATUS_COMPLETED, 'file_path' => 'exports/file.xlsx']);

        $this->getJson($response->json('data.links.self'))->assertJsonPath('data.links.download', route('api.v1.sites.exports.download', [$site->public_key, $export->uuid]));
        $this->get("/api/v1/sites/{$site->public_key}/exports/{$export->uuid}/download")->assertOk()->assertDownload('indiestats-blog-'.now()->format('Y-m-d').'.xlsx');
    }

    public function test_exports_need_their_ability_and_access_to_the_site(): void
    {
        $admin = User::factory()->admin()->create();
        $site = $this->site($admin);

        $this->token(abilities: [TokenAbility::StatsRead]);
        $this->postJson("/api/v1/sites/{$site->public_key}/exports")->assertForbidden();

        $this->token(User::factory()->base()->create(), [TokenAbility::ExportsWrite]);
        $this->postJson("/api/v1/sites/{$site->public_key}/exports")->assertForbidden();
    }
}
