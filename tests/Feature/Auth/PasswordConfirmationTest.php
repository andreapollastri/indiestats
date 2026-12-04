<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PasswordConfirmationTest extends TestCase
{
    use RefreshDatabase;

    public function test_confirm_password_screen_can_be_rendered(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('password.confirm'));

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('auth/confirm-password')
            ->where('provider', null));
    }

    public function test_the_security_page_asks_for_the_password_first(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('security.edit'))->assertRedirect(route('password.confirm'));
    }

    public function test_password_confirmation_requires_authentication(): void
    {
        $response = $this->get(route('password.confirm'));

        $response->assertRedirect(route('login'));
    }

    public function test_password_can_be_confirmed(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('password.confirm.store'), [
            'password' => 'password',
        ]);

        $response->assertRedirect(route('security.edit'));
        $response->assertSessionHas('auth.password_confirmed_at');
    }

    public function test_password_confirmation_still_honours_the_intended_url(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->withSession(['url.intended' => route('sites.index')])
            ->post(route('password.confirm.store'), [
                'password' => 'password',
            ]);

        $response->assertRedirect(route('sites.index'));
    }
}
