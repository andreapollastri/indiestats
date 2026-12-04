<?php

namespace Tests\Feature\Auth;

use App\Mail\SignInCode;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;
use PragmaRX\Google2FA\Google2FA;
use Symfony\Component\Mailer\Exception\TransportException;
use Tests\TestCase;

/**
 * Codes by email as second factor: asked for after the password, switched on from Settings → Security.
 */
class EmailCodesTest extends TestCase
{
    use RefreshDatabase;

    private const string PASSWORD = 'Secret-Passw0rd!';

    private function userWithEmailCodes(): User
    {
        $user = User::factory()->create(['email' => 'ada@example.com', 'password' => self::PASSWORD, 'locale' => 'en']);
        $user->forceFill(['email_two_factor_at' => now()])->save();

        return $user;
    }

    /**
     * The codes sent so far, oldest first.
     *
     * @return list<string>
     */
    private function sentCodes(): array
    {
        return Mail::sent(SignInCode::class)->map(fn (SignInCode $mail): string => $mail->code)->values()->all();
    }

    private function wrongCode(string $code): string
    {
        return $code === '000000' ? '111111' : '000000';
    }

    private function signIn(): TestResponse
    {
        return $this->post('/login', ['email' => 'ada@example.com', 'password' => self::PASSWORD]);
    }

    public function test_a_code_sent_by_email_is_asked_for_after_the_password(): void
    {
        Mail::fake();
        $user = $this->userWithEmailCodes();

        $this->signIn()->assertRedirect(route('email-code.show'));
        $this->assertGuest();
        Mail::assertSent(SignInCode::class, fn (SignInCode $mail): bool => $mail->hasTo('ada@example.com') && preg_match('/^\d{6}$/', $mail->code) === 1);

        $this->get(route('email-code.show'))->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('auth/email-code')
            ->where('email', 'a•••@example.com')
            ->where('pending', true)
            ->where('minutes', 10));

        $this->post(route('email-code.store'), ['code' => $this->sentCodes()[0]])->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->fresh()->last_login_at);
    }

    public function test_the_code_page_is_closed_to_whoever_did_not_type_the_password(): void
    {
        $this->userWithEmailCodes();

        $this->get(route('email-code.show'))->assertRedirect(route('login'));
        $this->post(route('email-code.store'), ['code' => '123456'])->assertRedirect(route('login'));
        $this->post(route('email-code.resend'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_a_wrong_code_is_refused_and_the_fifth_sends_back_to_the_password(): void
    {
        Mail::fake();
        $this->userWithEmailCodes();
        $this->signIn();
        $code = $this->sentCodes()[0];

        foreach (range(1, 4) as $attempt) {
            $this->post(route('email-code.store'), ['code' => $this->wrongCode($code)])->assertSessionHasErrors(['code' => 'The code is not right.']);
        }
        $this->post(route('email-code.store'), ['code' => $this->wrongCode($code)])->assertRedirect(route('login'))->assertSessionHasErrors('email');

        // The right code came too late: the password is asked for again.
        $this->post(route('email-code.store'), ['code' => $code])->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_the_code_expires_after_ten_minutes(): void
    {
        Mail::fake();
        $this->userWithEmailCodes();
        $this->signIn();

        $this->travel(11)->minutes();

        $this->post(route('email-code.store'), ['code' => $this->sentCodes()[0]])->assertRedirect(route('login'))->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_a_new_code_replaces_the_one_before(): void
    {
        Mail::fake();
        $user = $this->userWithEmailCodes();
        $this->signIn();

        $this->post(route('email-code.resend'))->assertRedirect(route('email-code.show'))->assertSessionHas('status');

        [$first, $second] = $this->sentCodes();
        // Two random codes are the same once in a million: only then the first one still works.
        if ($first !== $second) {
            $this->post(route('email-code.store'), ['code' => $first])->assertSessionHasErrors('code');
        }
        $this->post(route('email-code.store'), ['code' => $second])->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_only_five_codes_are_sent_in_a_quarter_of_an_hour(): void
    {
        Mail::fake();
        $this->userWithEmailCodes();
        $this->signIn();

        foreach (range(1, 4) as $request) {
            $this->post(route('email-code.resend'))->assertSessionHasNoErrors();
        }
        $this->post(route('email-code.resend'))->assertSessionHasErrors(['code' => 'Too many codes were asked for. Try again in a few minutes.']);
        Mail::assertSentCount(5);

        // Signing in again does not get round the limit.
        $this->flushSession();
        $this->signIn()->assertSessionHasErrors('email');
        Mail::assertSentCount(5);

        $this->travel(16)->minutes();
        $this->signIn()->assertRedirect(route('email-code.show'));
        Mail::assertSentCount(6);
    }

    public function test_ten_wrong_codes_in_an_hour_lock_the_codes_whatever_the_session(): void
    {
        Mail::fake();
        $this->userWithEmailCodes();

        foreach (range(1, 2) as $signIn) {
            $this->flushSession();
            $this->signIn()->assertRedirect(route('email-code.show'));
            $wrong = $this->wrongCode($this->sentCodes()[$signIn - 1]);
            foreach (range(1, 5) as $attempt) {
                $this->post(route('email-code.store'), ['code' => $wrong]);
            }
        }

        $this->flushSession();
        $this->signIn()->assertRedirect(route('email-code.show'));
        $this->post(route('email-code.store'), ['code' => $this->sentCodes()[2]])->assertRedirect(route('login'))->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_the_authenticator_app_is_asked_first_and_the_email_is_the_way_in_without_it(): void
    {
        Mail::fake();
        $user = $this->userWithEmailCodes();
        $user->forceFill(['two_factor_secret' => Crypt::encrypt((new Google2FA)->generateSecretKey()), 'two_factor_confirmed_at' => now()])->save();

        $this->signIn()->assertRedirect(route('two-factor.login'));
        Mail::assertNothingSent();
        $this->get(route('two-factor.login'))->assertInertia(fn (Assert $page) => $page->component('auth/two-factor-challenge')->where('emailCodes', true));

        $this->post(route('email-code.resend'))->assertRedirect(route('email-code.show'));
        $this->post(route('email-code.store'), ['code' => $this->sentCodes()[0]])->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_the_email_is_not_offered_to_whoever_only_has_the_authenticator_app(): void
    {
        Mail::fake();
        $user = User::factory()->create(['email' => 'ada@example.com', 'password' => self::PASSWORD]);
        $user->forceFill(['two_factor_secret' => Crypt::encrypt((new Google2FA)->generateSecretKey()), 'two_factor_confirmed_at' => now()])->save();

        $this->signIn()->assertRedirect(route('two-factor.login'));
        $this->get(route('two-factor.login'))->assertInertia(fn (Assert $page) => $page->where('emailCodes', false));

        $this->post(route('email-code.resend'))->assertRedirect(route('login'));
        Mail::assertNothingSent();
    }

    public function test_codes_by_email_are_switched_on_with_a_code_from_the_mailbox(): void
    {
        Mail::fake();
        $user = User::factory()->create(['email' => 'ada@example.com', 'locale' => 'en']);
        $this->actingAs($user)->withSession(['auth.password_confirmed_at' => time()]);

        $this->post(route('security.email-codes.send'))->assertSessionHas('success');
        Mail::assertSent(SignInCode::class, fn (SignInCode $mail): bool => $mail->hasTo('ada@example.com'));
        $code = $this->sentCodes()[0];
        $this->get(route('security.edit'))->assertInertia(fn (Assert $page) => $page->where('emailCodes.pending', true)->where('emailCodes.enabled', false));

        $this->put(route('security.email-codes.enable'), ['code' => $this->wrongCode($code)])->assertSessionHasErrors(['code' => 'The code is not right.']);
        $this->assertFalse($user->fresh()->usesEmailCodes());

        $this->put(route('security.email-codes.enable'), ['code' => $code])->assertSessionHasNoErrors()->assertSessionHas('success');
        $this->assertTrue($user->fresh()->usesEmailCodes());
        $this->get(route('security.edit'))->assertInertia(fn (Assert $page) => $page
            ->component('settings/security')
            ->where('emailCodes.enabled', true)
            ->where('emailCodes.email', 'ada@example.com'));
    }

    public function test_the_code_of_a_sign_in_does_not_switch_codes_on(): void
    {
        Mail::fake();
        $user = User::factory()->create(['email' => 'ada@example.com', 'locale' => 'en']);
        $this->actingAs($user)->withSession(['auth.password_confirmed_at' => time()]);

        // Only a code asked for from Settings proves the mailbox.
        $this->put(route('security.email-codes.enable'), ['code' => '123456'])->assertSessionHasErrors('code');
        $this->assertFalse($user->fresh()->usesEmailCodes());
    }

    public function test_codes_by_email_are_switched_off_and_the_password_is_enough_again(): void
    {
        Mail::fake();
        $user = $this->userWithEmailCodes();
        $this->actingAs($user)->withSession(['auth.password_confirmed_at' => time()]);

        $this->delete(route('security.email-codes.disable'))->assertSessionHas('success');
        $this->assertFalse($user->fresh()->usesEmailCodes());

        $this->post('/logout');
        $this->signIn()->assertRedirect(route('dashboard'));
        Mail::assertNothingSent();
    }

    public function test_managing_codes_by_email_asks_for_the_password_again(): void
    {
        Mail::fake();
        $user = User::factory()->create();
        $this->actingAs($user);

        $this->post(route('security.email-codes.send'))->assertRedirect(route('password.confirm'));
        $this->put(route('security.email-codes.enable'), ['code' => '123456'])->assertRedirect(route('password.confirm'));
        $this->delete(route('security.email-codes.disable'))->assertRedirect(route('password.confirm'));

        Mail::assertNothingSent();
        $this->assertFalse($user->fresh()->usesEmailCodes());
    }

    public function test_a_mail_server_that_is_down_is_said_and_reported_instead_of_breaking_the_page(): void
    {
        Exceptions::fake();
        $this->userWithEmailCodes();
        Mail::shouldReceive('to')->andThrow(new TransportException('Connection refused'));

        $this->signIn()
            ->assertRedirect()
            ->assertSessionHasErrors(['email' => 'The code could not be sent. Try again in a while, or ask an administrator.']);

        $this->assertGuest();
        $this->get(route('email-code.show'))->assertRedirect(route('login'));
        Exceptions::assertReported(TransportException::class);
    }

    public function test_the_code_is_written_in_the_language_of_the_person(): void
    {
        Mail::fake();
        $user = $this->userWithEmailCodes();
        $user->forceFill(['locale' => 'it'])->save();

        $this->signIn();

        Mail::assertSent(SignInCode::class, fn (SignInCode $mail): bool => $mail->locale === 'it');
    }

    public function test_the_email_shows_the_code_and_how_long_it_works(): void
    {
        $mail = new SignInCode('042917', 10);

        $mail->assertSeeInHtml('042917');
        $mail->assertSeeInText('10 minutes');
        $mail->assertHasSubject('Your IndieStats code: 042917');
    }
}
