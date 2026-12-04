<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_base_user_cannot_access_users_section(): void
    {
        $user = User::factory()->base()->create();

        $this->actingAs($user)->get(route('users.index'))->assertForbidden();
    }

    public function test_admin_can_view_users_index(): void
    {
        $admin = User::factory()->admin()->create(['name' => 'Ada']);
        $member = User::factory()->base()->create(['name' => 'Bea']);
        $site = $admin->ownedSites()->create(['name' => 'Blog', 'allowed_domains' => 'example.com']);
        $site->assignedUsers()->syncWithoutDetaching([$member->id]);

        $this->actingAs($admin)->get(route('users.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('users/index')
                ->has('users.data', 2)
                ->where('users.data.0.name', 'Ada')
                ->where('users.data.0.role', 'admin')
                ->where('users.data.0.sites_count', null)
                ->where('users.data.0.is_self', true)
                ->where('users.data.1.name', 'Bea')
                ->where('users.data.1.role', 'base')
                ->where('users.data.1.sites_count', 1));
    }

    public function test_admin_can_search_users(): void
    {
        $admin = User::factory()->admin()->create(['name' => 'Ada']);
        User::factory()->base()->create(['name' => 'Bea', 'email' => 'bea@example.test']);

        $this->actingAs($admin)->get(route('users.index', ['search' => 'bea@']))
            ->assertInertia(fn (Assert $page) => $page->has('users.data', 1)->where('users.data.0.name', 'Bea')->where('search', 'bea@'));
    }

    public function test_last_login_is_sent_in_utc_for_the_viewer_timezone(): void
    {
        $admin = User::factory()->admin()->create(['locale' => 'it', 'timezone' => 'Europe/Rome']);
        $member = User::factory()->base()->create(['timezone' => 'America/New_York']);
        $member->forceFill(['last_login_at' => '2026-10-07 08:00:00'])->save();

        // The interface formats it in the viewer's zone (Europe/Rome: 10:00), never in the member's.
        $this->actingAs($admin)->get(route('users.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('auth.user.timezone', 'Europe/Rome')
                ->where('users.data', fn ($users) => collect($users)->firstWhere('id', $member->id)['last_login_at'] === '2026-10-07T08:00:00+00:00'));
    }

    public function test_admin_cannot_delete_own_account_via_users_section(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->from(route('users.index'))
            ->delete(route('users.destroy', $admin))
            ->assertForbidden();
    }

    public function test_edit_user_page_carries_the_role_and_the_assigned_sites(): void
    {
        $actingAdmin = User::factory()->admin()->create();
        $targetAdmin = User::factory()->admin()->create();
        $actingAdmin->ownedSites()->create(['name' => 'Blog', 'allowed_domains' => 'example.com']);

        $response = $this->actingAs($actingAdmin)->get(route('users.edit', $targetAdmin));

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('users/form')
            ->where('user.role', 'admin')
            ->where('user.site_ids', [])
            ->has('sites', 1)
            ->where('roles', ['admin', 'base']));
    }

    public function test_edit_user_page_shows_site_assignment_when_role_is_base(): void
    {
        $actingAdmin = User::factory()->admin()->create();
        $baseUser = User::factory()->base()->create();
        $site = $actingAdmin->ownedSites()->create(['name' => 'Blog', 'allowed_domains' => 'example.com']);
        $site->assignedUsers()->syncWithoutDetaching([$baseUser->id]);

        $response = $this->actingAs($actingAdmin)->get(route('users.edit', $baseUser));

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->where('user.role', 'base')
            ->where('user.site_ids', [$site->id]));
    }

    public function test_create_user_page_is_rendered(): void
    {
        $this->actingAs(User::factory()->admin()->create())->get(route('users.create'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('users/form')->where('user', null)->has('passwordRules'));
    }

    public function test_admin_creates_a_base_user_with_sites(): void
    {
        $admin = User::factory()->admin()->create();
        $site = $admin->ownedSites()->create(['name' => 'Blog', 'allowed_domains' => 'example.com']);

        $this->actingAs($admin)->post(route('users.store'), [
            'name' => 'New Person',
            'email' => 'new@example.test',
            'password' => 'Valid-Test-P@ssw0rd',
            'password_confirmation' => 'Valid-Test-P@ssw0rd',
            'role' => 'base',
            'site_ids' => [$site->id],
        ])->assertRedirect(route('users.index'))->assertSessionHas('success');

        $created = User::query()->where('email', 'new@example.test')->firstOrFail();
        $this->assertFalse($created->isAdmin());
        $this->assertSame([$site->id], $created->assignedSites()->pluck('sites.id')->all());
    }

    public function test_the_users_page_tells_the_second_factors_of_each_person(): void
    {
        $admin = User::factory()->admin()->create(['name' => 'Ada']);
        $withEverything = User::factory()->create(['name' => 'Bob']);
        $withEverything->forceFill(['two_factor_secret' => Crypt::encrypt('secret'), 'two_factor_confirmed_at' => now(), 'email_two_factor_at' => now()])->save();
        $withEverything->passkeys()->createMany([
            ['name' => 'Laptop', 'credential_id' => 'credential-1', 'credential' => ['publicKey' => 'x']],
            ['name' => 'Phone', 'credential_id' => 'credential-2', 'credential' => ['publicKey' => 'x']],
        ]);

        $this->actingAs($admin)->get(route('users.index'))->assertInertia(fn (Assert $page) => $page
            ->where('users.data.0.name', 'Ada')
            ->where('users.data.0.two_factor_enabled', false)
            ->where('users.data.0.email_codes', false)
            ->where('users.data.0.passkeys', 0)
            ->where('users.data.1.two_factor_enabled', true)
            ->where('users.data.1.email_codes', true)
            ->where('users.data.1.passkeys', 2));
    }

    public function test_an_administrator_removes_the_second_factor_of_somebody_who_lost_it(): void
    {
        $admin = User::factory()->admin()->create();
        $person = User::factory()->base()->create(['name' => 'Bob']);
        $person->forceFill(['two_factor_secret' => Crypt::encrypt('secret'), 'two_factor_recovery_codes' => Crypt::encrypt('[]'), 'two_factor_confirmed_at' => now(), 'email_two_factor_at' => now()])->save();
        $person->passkeys()->create(['name' => 'Laptop', 'credential_id' => 'credential-1', 'credential' => ['publicKey' => 'x']]);
        $this->actingAs($admin);

        // Taking somebody's protection away asks for the password again.
        $this->post(route('users.second-factor.reset', $person))->assertRedirect(route('password.confirm'));
        $this->assertTrue($person->fresh()->hasSecondFactor());

        $this->withSession(['auth.password_confirmed_at' => time()]);
        $this->post(route('users.second-factor.reset', $person))->assertSessionHas('success');

        $person->refresh();
        $this->assertFalse($person->hasEnabledTwoFactorAuthentication());
        $this->assertNull($person->two_factor_recovery_codes);
        $this->assertFalse($person->usesEmailCodes());
        $this->assertSame(0, $person->passkeys()->count());
        $this->assertFalse($person->hasSecondFactor());

        // Not on oneself (Settings → Security is the place), and not by a base user.
        $this->post(route('users.second-factor.reset', $admin))->assertStatus(422);
        $this->actingAs($person)->withSession(['auth.password_confirmed_at' => time()])->post(route('users.second-factor.reset', $admin))->assertForbidden();
    }
}
