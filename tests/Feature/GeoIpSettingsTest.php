<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\AppSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class GeoIpSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_access_geoip_update_route(): void
    {
        $this->put(route('geoip.settings.update'), [])->assertRedirect(route('login'));
    }

    public function test_base_user_cannot_update_geoip_settings(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->put(route('geoip.settings.update'), ['geoip_maxmind_license_key' => 'x'])
            ->assertForbidden();
    }

    public function test_admin_can_save_geoip_license_key(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->from(route('preferences.edit'))
            ->put(route('geoip.settings.update'), [
                'geoip_maxmind_license_key' => 'maxmind-test-key',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame('maxmind-test-key', AppSetting::instance()->geoip_maxmind_license_key);
    }

    public function test_admin_can_clear_geoip_license_key(): void
    {
        $admin = User::factory()->admin()->create();
        $settings = AppSetting::instance();
        $settings->geoip_maxmind_license_key = 'stored-key';
        $settings->save();

        $this->actingAs($admin)
            ->from(route('preferences.edit'))
            ->put(route('geoip.settings.update'), [
                'clear_geoip_license_key' => '1',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertNull(AppSetting::instance()->geoip_maxmind_license_key);
    }

    public function test_admin_sees_the_geolocation_page(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get(route('geoip.settings.edit'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('settings/geoip')
                ->where('geoip.license_configured', false)
                ->has('geoip.database_exists')
                ->has('asn.database_exists'));
    }

    public function test_the_page_tells_a_saved_key_without_showing_it(): void
    {
        $admin = User::factory()->admin()->create();
        AppSetting::instance()->update(['geoip_maxmind_license_key' => 'secret-license']);

        $response = $this->actingAs($admin)->get(route('geoip.settings.edit'));

        $response->assertInertia(fn (Assert $page) => $page->where('geoip.license_configured', true));
        $response->assertDontSee('secret-license');
    }

    public function test_base_user_cannot_open_the_geolocation_page(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('geoip.settings.edit'))
            ->assertForbidden();
    }
}
