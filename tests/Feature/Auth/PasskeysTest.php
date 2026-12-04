<?php

namespace Tests\Feature\Auth;

use App\Models\AppSetting;
use App\Models\SsoProvider;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Passkeys\Passkey;
use Laravel\Passkeys\Passkeys;
use Tests\TestCase;

/**
 * Passkeys sign in without the password and the code, confirm the password, and are managed in
 * Settings → Security. The WebAuthn ceremony itself is laravel/passkeys': here, what IndieStats adds.
 */
class PasskeysTest extends TestCase
{
    use RefreshDatabase;

    private function passkeyOf(User $user, string $name = 'MacBook'): Passkey
    {
        // The id of a credential is base64url, as the browser gives it.
        $id = rtrim(strtr(base64_encode('credential-'.$name), '+/', '-_'), '=');

        return $user->passkeys()->create(['name' => $name, 'credential_id' => $id, 'credential' => ['publicKey' => 'x']]);
    }

    public function test_the_sign_in_page_offers_passkeys_to_guests(): void
    {
        config(['app.url' => 'https://stats.example.com', 'passkeys.relying_party_id' => 'stats.example.com']);

        $this->getJson(route('passkey.login-options'))
            ->assertOk()
            ->assertJsonPath('options.rpId', 'stats.example.com')
            ->assertJsonStructure(['options' => ['challenge', 'rpId']]);

        $this->getJson('/.well-known/passkey-endpoints')
            ->assertOk()
            ->assertExactJson(['enroll' => route('security.edit'), 'manage' => route('security.edit')]);
    }

    public function test_adding_a_passkey_asks_for_the_password_again(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->getJson(route('passkey.registration-options'))->assertStatus(423);

        $this->withSession(['auth.password_confirmed_at' => time()])
            ->getJson(route('passkey.registration-options'))
            ->assertOk()
            ->assertJsonPath('options.user.displayName', $user->name)
            ->assertJsonStructure(['options' => ['challenge', 'rp', 'user']]);
    }

    public function test_the_security_page_lists_the_passkeys_of_the_user_only(): void
    {
        $user = User::factory()->create();
        $this->passkeyOf($user, 'YubiKey');
        $this->passkeyOf(User::factory()->create(), 'Somebody else');

        $this->actingAs($user)
            ->withSession(['auth.password_confirmed_at' => time()])
            ->get(route('security.edit'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('settings/security')
                ->has('passkeys', 1)
                ->where('passkeys.0.name', 'YubiKey')
                ->where('passkeys.0.last_used_at', null));

        $this->assertTrue($user->hasSecondFactor());
    }

    public function test_a_passkey_is_removed_by_its_owner_only(): void
    {
        $user = User::factory()->create();
        $mine = $this->passkeyOf($user, 'Mine');
        $theirs = $this->passkeyOf(User::factory()->create(), 'Theirs');
        $this->actingAs($user)->withSession(['auth.password_confirmed_at' => time()]);

        $this->deleteJson(route('passkey.destroy', $theirs->id))->assertForbidden();
        $this->deleteJson(route('passkey.destroy', $mine->id))->assertSuccessful();

        $this->assertNull($mine->fresh());
        $this->assertNotNull($theirs->fresh());
    }

    public function test_the_password_confirmation_offers_a_passkey_to_whoever_has_one(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $this->get(route('password.confirm'))->assertInertia(fn (Assert $page) => $page->component('auth/confirm-password')->where('passkeys', false));

        $this->passkeyOf($user);

        $this->get(route('password.confirm'))->assertInertia(fn (Assert $page) => $page->where('passkeys', true));
        $this->getJson(route('passkey.confirm-options'))->assertOk()->assertJsonStructure(['options' => ['challenge', 'allowCredentials']]);
    }

    public function test_with_single_sign_on_only_a_passkey_signs_in_administrators_alone(): void
    {
        $admin = $this->passkeyOf(User::factory()->admin()->create(), 'Admin key')->load('user');
        $member = $this->passkeyOf(User::factory()->base()->create(), 'Member key')->load('user');
        $request = Request::create('/passkeys/login', 'POST');

        $this->assertTrue(Passkeys::allowsLogin($request, $member));

        SsoProvider::factory()->create();
        AppSetting::instance()->update(['sso_only' => true]);

        $this->assertTrue(Passkeys::allowsLogin($request, $admin));
        $this->assertFalse(Passkeys::allowsLogin($request, $member));
    }

    public function test_the_sign_in_page_hides_passkeys_with_single_sign_on_only(): void
    {
        SsoProvider::factory()->create();
        AppSetting::instance()->update(['sso_only' => true]);

        // The page decides from passwordSignIn: passkeys follow the password.
        $this->get(route('login'))->assertInertia(fn (Assert $page) => $page->where('passwordSignIn', false));
        $this->get(route('login', ['local' => 1]))->assertInertia(fn (Assert $page) => $page->where('passwordSignIn', true));
    }
}
