<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * A passkey or a security key as the second factor after the password: asked for, limited to the
 * passkeys of the same account, and never a way around the password step.
 */
class PasskeySecondFactorTest extends TestCase
{
    use RefreshDatabase;

    private const string PASSWORD = 'Secret-Passw0rd!';

    private function personWithPasskey(string $email = 'ada@example.com', string $credentialId = 'Y3JlZGVudGlhbC1hZGE'): User
    {
        $user = User::factory()->create(['email' => $email, 'password' => self::PASSWORD]);
        $user->passkeys()->create(['name' => 'Laptop', 'credential_id' => $credentialId, 'credential' => ['publicKey' => 'x']]);

        return $user;
    }

    public function test_a_password_is_followed_by_the_passkey_of_the_account(): void
    {
        $this->personWithPasskey();

        $this->post('/login', ['email' => 'ada@example.com', 'password' => self::PASSWORD])->assertRedirect('/two-factor-challenge');
        $this->assertGuest();

        $this->get('/two-factor-challenge')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('auth/two-factor-challenge')
            ->where('authenticatorApp', false)
            ->where('passkeys', true)
            ->where('emailCodes', false));
    }

    public function test_the_challenge_offers_only_the_passkeys_of_that_account(): void
    {
        $this->personWithPasskey();
        $this->personWithPasskey('grace@example.com', 'Y3JlZGVudGlhbC1ncmFjZQ');

        $this->post('/login', ['email' => 'ada@example.com', 'password' => self::PASSWORD]);

        $options = $this->getJson('/two-factor-challenge/passkey/options')->assertOk()->json('options');

        $this->assertSame(['Y3JlZGVudGlhbC1hZGE'], array_column($options['allowCredentials'], 'id'));
        $this->assertSame('required', $options['userVerification']);
    }

    public function test_without_the_password_step_there_is_no_passkey_challenge(): void
    {
        $this->personWithPasskey();

        $this->getJson('/two-factor-challenge/passkey/options')->assertStatus(409);
        $this->postJson('/two-factor-challenge/passkey', ['credential' => ['id' => 'x', 'rawId' => 'x', 'type' => 'public-key', 'response' => ['a' => 'b']]])
            ->assertUnprocessable();
        $this->assertGuest();
    }

    public function test_a_credential_that_does_not_verify_leaves_the_person_out(): void
    {
        $this->personWithPasskey();

        $this->post('/login', ['email' => 'ada@example.com', 'password' => self::PASSWORD]);
        $this->getJson('/two-factor-challenge/passkey/options')->assertOk();

        $this->postJson('/two-factor-challenge/passkey', ['credential' => ['id' => 'bm9wZQ', 'rawId' => 'bm9wZQ', 'type' => 'public-key', 'response' => ['clientDataJSON' => 'e30', 'authenticatorData' => 'AA', 'signature' => 'AA']]])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('credential');

        $this->assertGuest();
    }
}
