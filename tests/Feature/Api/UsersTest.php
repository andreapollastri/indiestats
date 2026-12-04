<?php

namespace Tests\Feature\Api;

use App\Api\TokenAbility;
use App\Models\User;

class UsersTest extends ApiTestCase
{
    public function test_an_administrator_lists_and_reads_users(): void
    {
        $admin = $this->token(User::factory()->admin()->create(['name' => 'Ada']), [TokenAbility::UsersRead]);
        $site = $this->site($admin);
        $member = User::factory()->base()->create(['name' => 'Bea', 'email' => 'bea@example.test']);
        $site->assignedUsers()->syncWithoutDetaching([$member->id]);

        $this->getJson('/api/v1/users')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.name', 'Ada')
            ->assertJsonMissingPath('data.0.sites')
            ->assertJsonPath('data.1.sites', [$site->public_key]);

        $this->getJson('/api/v1/users?role=base')->assertJsonCount(1, 'data');
        $this->getJson('/api/v1/users?search=bea@')->assertJsonCount(1, 'data');
        $this->getJson("/api/v1/users/{$member->id}")->assertOk()->assertJsonPath('data.email', 'bea@example.test')->assertJsonMissingPath('data.password');

        // The second factors, without anything that could be used.
        $member->forceFill(['email_two_factor_at' => now()])->save();
        $member->passkeys()->create(['name' => 'Laptop', 'credential_id' => 'credential-1', 'credential' => ['publicKey' => 'x']]);
        $this->getJson("/api/v1/users/{$member->id}")
            ->assertJsonPath('data.two_factor_enabled', false)
            ->assertJsonPath('data.email_codes_enabled', true)
            ->assertJsonPath('data.passkeys', 1)
            ->assertJsonMissingPath('data.two_factor_secret');
    }

    public function test_an_administrator_creates_changes_and_deletes_a_user(): void
    {
        $admin = $this->token(abilities: [TokenAbility::UsersRead, TokenAbility::UsersWrite]);
        $site = $this->site($admin);

        $id = $this->postJson('/api/v1/users', [
            'name' => 'New Person',
            'email' => 'New@Example.test',
            'password' => 'Valid-Test-P@ssw0rd',
            'role' => 'base',
            'locale' => 'it',
            'timezone' => 'Europe/Rome',
            'sites' => [$site->public_key],
        ])->assertCreated()
            ->assertJsonPath('data.email', 'new@example.test')
            ->assertJsonPath('data.sites', [$site->public_key])
            ->assertJsonPath('data.locale', 'it')
            ->json('data.id');

        $this->patchJson("/api/v1/users/{$id}", ['role' => 'admin'])->assertOk()->assertJsonPath('data.role', 'admin')->assertJsonMissingPath('data.sites');
        $this->assertSame([], User::query()->find($id)->assignedSites()->pluck('sites.id')->all());

        $this->patchJson("/api/v1/users/{$id}", ['role' => 'base', 'sites' => []])->assertOk()->assertJsonPath('data.sites', []);
        $this->patchJson("/api/v1/users/{$id}", ['email' => $admin->email])->assertUnprocessable()->assertJsonValidationErrors('email');

        $this->deleteJson("/api/v1/users/{$id}")->assertNoContent();
        $this->assertNull(User::query()->find($id));
    }

    public function test_an_administrator_cannot_demote_or_delete_themselves_nor_delete_the_owner_of_sites(): void
    {
        $admin = $this->token(abilities: [TokenAbility::UsersWrite]);
        $owner = User::factory()->admin()->create();
        $this->site($owner);

        $this->patchJson("/api/v1/users/{$admin->id}", ['role' => 'base'])->assertStatus(422);
        $this->deleteJson("/api/v1/users/{$admin->id}")->assertForbidden();
        $this->deleteJson("/api/v1/users/{$owner->id}")->assertStatus(409);
        $this->assertTrue($admin->fresh()->isAdmin());
    }

    public function test_base_users_never_manage_users(): void
    {
        $this->token(User::factory()->base()->create(), [TokenAbility::UsersRead, TokenAbility::UsersWrite]);

        $this->getJson('/api/v1/users')->assertForbidden();
        $this->postJson('/api/v1/users', ['name' => 'X', 'email' => 'x@example.test', 'password' => 'Valid-Test-P@ssw0rd', 'role' => 'admin'])->assertForbidden();
    }
}
