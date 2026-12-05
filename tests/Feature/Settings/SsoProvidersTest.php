<?php

namespace Tests\Feature\Settings;

use App\Models\AppSetting;
use App\Models\SsoIdentity;
use App\Models\SsoProvider;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\FakeIdentityProvider;
use Tests\TestCase;

/**
 * Settings → Single sign-on.
 */
class SsoProvidersTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function form(array $overrides = []): array
    {
        return [
            'name' => 'Acme ID',
            'preset' => 'keycloak',
            'issuer' => FakeIdentityProvider::ISSUER,
            'client_id' => 'indiestats',
            'client_secret' => 'the-secret',
            'scopes' => 'openid profile email',
            'email_claim' => 'email',
            'enabled' => true,
            'trust_email' => false,
            'create_users' => true,
            'allowed_domains' => ' Example.com; @acme.org,example.com ',
            'default_role' => 'base',
            'role_claim' => 'groups',
            'role_map' => [['value' => 'marketing', 'role' => 'admin']],
            'sync_roles' => false,
            'requires_second_factor' => false,
            'logout_at_provider' => true,
            ...$overrides,
        ];
    }

    private function administrator(): User
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->withSession(['auth.password_confirmed_at' => time()]);

        return $admin;
    }

    public function test_only_people_allowed_to_manage_single_sign_on_get_in_after_confirming_who_they_are(): void
    {
        $this->actingAs(User::factory()->base()->create())->withSession(['auth.password_confirmed_at' => time()]);
        $this->get('/settings/sso')->assertForbidden();
        $this->post('/settings/sso', $this->form())->assertForbidden();
        $this->put('/settings/sso/only', ['enabled' => true])->assertForbidden();

        $this->actingAs(User::factory()->admin()->create())->withSession(['auth.password_confirmed_at' => null]);
        $this->get('/settings/sso')->assertRedirect(route('password.confirm'));

        $this->administrator();
        $this->get('/settings/sso')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('settings/sso')
            ->where('providers', [])
            ->where('ssoOnly', false)
            ->where('callbackPattern', url('/auth/sso/{name}/callback'))
            ->has('presets', 9)
            ->where('presets.0.id', 'checkin')
            ->where('presets.6.id', 'pocket-id')
            ->where('presets.8.id', 'custom')
            ->where('roles', ['admin', 'base']));
    }

    public function test_a_provider_is_added_with_its_secret_encrypted_and_never_shown_again(): void
    {
        $this->administrator();

        $this->post('/settings/sso', $this->form())->assertSessionHasNoErrors()->assertRedirect();

        $provider = SsoProvider::query()->sole();
        $this->assertSame('acme-id', $provider->slug);
        $this->assertSame('the-secret', $provider->client_secret);
        $this->assertSame(['example.com', 'acme.org'], $provider->allowed_domains);
        $this->assertEquals([['value' => 'marketing', 'role' => 'admin']], $provider->role_map);
        $this->assertTrue($provider->create_users);
        $this->assertTrue($provider->logout_at_provider);

        $stored = (string) DB::table('sso_providers')->value('client_secret');
        $this->assertStringNotContainsString('the-secret', $stored);

        $this->get('/settings/sso')->assertInertia(fn (Assert $page) => $page
            ->has('providers', 1)
            ->where('providers.0.slug', 'acme-id')
            ->where('providers.0.has_secret', true)
            ->where('providers.0.callback_url', url('/auth/sso/acme-id/callback'))
            ->where('providers.0.allowed_domains', 'example.com, acme.org')
            ->where('providers.0.people', 0)
            ->missing('providers.0.client_secret'));

        $this->get('/settings/sso')->assertDontSee('the-secret');
    }

    public function test_two_providers_with_the_same_name_get_different_addresses(): void
    {
        $this->administrator();
        config(['sso.provider' => ['slug' => 'acme-id-2', 'issuer' => FakeIdentityProvider::ISSUER, 'client_id' => 'env']]);

        $this->post('/settings/sso', $this->form());
        $this->post('/settings/sso', $this->form());

        $this->assertSame(['acme-id', 'acme-id-3'], SsoProvider::query()->orderBy('id')->pluck('slug')->all());
    }

    public function test_saving_without_a_secret_keeps_the_saved_one_and_the_address_never_changes(): void
    {
        $this->administrator();
        $this->post('/settings/sso', $this->form());
        $provider = SsoProvider::query()->sole();

        $this->put("/settings/sso/{$provider->id}", $this->form(['name' => 'Company login', 'client_secret' => '', 'enabled' => false, 'allowed_domains' => '']))
            ->assertSessionHasNoErrors();

        $provider->refresh();
        $this->assertSame('Company login', $provider->name);
        $this->assertSame('acme-id', $provider->slug);
        $this->assertSame('the-secret', $provider->client_secret);
        $this->assertNull($provider->allowed_domains);
        $this->assertFalse($provider->enabled);

        $this->put("/settings/sso/{$provider->id}", $this->form(['client_secret' => 'a-new-secret']));
        $this->assertSame('a-new-secret', $provider->fresh()->client_secret);

        $this->put("/settings/sso/{$provider->id}", $this->form(['client_secret' => '', 'clear_secret' => true]));
        $this->assertNull($provider->fresh()->client_secret);
    }

    public function test_what_does_not_make_sense_is_refused(): void
    {
        $this->administrator();

        $this->post('/settings/sso', $this->form(['issuer' => 'https://login.microsoftonline.com/{tenant-id}/v2.0']))->assertSessionHasErrors('issuer');
        $this->post('/settings/sso', $this->form(['issuer' => 'ftp://idp.example.test']))->assertSessionHasErrors('issuer');
        $this->post('/settings/sso', $this->form(['preset' => 'facebook']))->assertSessionHasErrors('preset');
        $this->post('/settings/sso', $this->form(['allowed_domains' => 'example.com, not a domain']))->assertSessionHasErrors('allowed_domains');
        $this->post('/settings/sso', $this->form(['default_role' => 'owner']))->assertSessionHasErrors('default_role');
        $this->post('/settings/sso', $this->form(['role_map' => [['value' => 'x', 'role' => 'owner']]]))->assertSessionHasErrors('role_map.0.role');
        $this->post('/settings/sso', $this->form(['scopes' => 'openid <script>']))->assertSessionHasErrors('scopes');

        $this->assertSame(0, SsoProvider::query()->count());
    }

    public function test_the_connection_can_be_tried_without_signing_anybody_in(): void
    {
        $this->administrator();
        $idp = FakeIdentityProvider::start();
        $provider = SsoProvider::factory()->create(['slug' => 'acme']);

        $this->post('/settings/sso/acme/test')->assertSessionHas('success');

        $idp->discovery['issuer'] = 'https://somewhere-else.example.test';
        $this->post('/settings/sso/acme/test')->assertSessionHas('error')->assertSessionMissing('success');

        $provider->update(['issuer' => 'https://unreachable.example.test']);
        $this->post('/settings/sso/acme/test')->assertSessionHas('error');
        $this->post('/settings/sso/unknown/test')->assertNotFound();
    }

    public function test_removing_a_provider_keeps_the_accounts_and_forgets_the_ties(): void
    {
        $admin = $this->administrator();
        $provider = SsoProvider::factory()->create(['slug' => 'acme']);
        $other = SsoProvider::factory()->create(['slug' => 'other']);
        SsoIdentity::query()->create(['user_id' => $admin->id, 'provider' => 'acme', 'subject' => 'one']);
        SsoIdentity::query()->create(['user_id' => $admin->id, 'provider' => 'other', 'subject' => 'two']);

        $this->get('/settings/sso')->assertInertia(fn (Assert $page) => $page->where('providers.0.people', 1));

        $this->delete("/settings/sso/{$provider->id}")->assertRedirect();

        $this->assertNull($provider->fresh());
        $this->assertNotNull($admin->fresh());
        $this->assertSame(['other'], SsoIdentity::query()->pluck('provider')->all());
        $this->assertNotNull($other->fresh());
    }

    public function test_single_sign_on_only_needs_a_provider_and_ends_with_the_last_one(): void
    {
        $this->administrator();

        $this->put('/settings/sso/only', ['enabled' => true])->assertSessionHas('error');
        $this->assertFalse(AppSetting::instance()->sso_only);

        $provider = SsoProvider::factory()->create();
        $this->put('/settings/sso/only', ['enabled' => true])->assertSessionHas('success');
        $this->assertTrue(AppSetting::instance()->sso_only);
        $this->assertTrue(SsoProvider::isTheOnlyWayIn());

        $this->put("/settings/sso/{$provider->id}", $this->form(['enabled' => false]))->assertSessionHasNoErrors();
        $this->assertFalse(AppSetting::instance()->sso_only);

        $provider->update(['enabled' => true]);
        AppSetting::instance()->update(['sso_only' => true]);
        $this->delete("/settings/sso/{$provider->id}");
        $this->assertFalse(AppSetting::instance()->sso_only);
    }

    public function test_the_provider_of_the_environment_is_listed_but_cannot_be_changed_here(): void
    {
        $this->administrator();
        config(['sso.provider' => ['slug' => 'company', 'name' => 'Company login', 'issuer' => FakeIdentityProvider::ISSUER, 'client_id' => 'indiestats', 'client_secret' => 'environment-secret']]);
        SsoProvider::factory()->create(['slug' => 'acme', 'name' => 'Acme ID']);

        $this->get('/settings/sso')->assertInertia(fn (Assert $page) => $page
            ->has('providers', 2)
            ->where('providers.0.slug', 'company')
            ->where('providers.0.from_environment', true)
            ->where('providers.0.id', null)
            ->where('providers.0.has_secret', true)
            ->where('providers.1.from_environment', false));

        FakeIdentityProvider::start();
        $this->post('/settings/sso/company/test')->assertSessionHas('success');
        $this->assertSame(1, SsoProvider::query()->count());
    }
}
