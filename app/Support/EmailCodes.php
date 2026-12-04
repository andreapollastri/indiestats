<?php

namespace App\Support;

use App\Mail\SignInCode;
use App\Models\User;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Throwable;

/**
 * Six-digit codes sent by email, as a second factor.
 *
 * A code lives in the session that asked for it — so it only works in that browser — as a keyed hash,
 * for ten minutes and five attempts. Asking for codes and typing wrong ones are both limited per person.
 * `$purpose` keeps the code of a sign-in apart from the one that proves the mailbox when codes are
 * switched on.
 */
class EmailCodes
{
    public const int MINUTES = 10;

    public const int ATTEMPTS = 5;

    /** Codes one person may ask for in a quarter of an hour. */
    private const int SENDS = 5;

    /** Wrong codes one person may type in an hour, whatever the browser. */
    private const int FAILURES = 10;

    /**
     * Sends a new code. Returns null when it went, or what to tell the person when it did not:
     * too many codes were asked for, or the mail could not be handed over.
     */
    public function send(User $user, Session $session, string $purpose): ?string
    {
        if (! RateLimiter::attempt("email-code-sends:{$user->getKey()}", self::SENDS, fn (): bool => true, 900)) {
            return __('Too many codes were asked for. Try again in a few minutes.');
        }

        $code = str_pad((string) random_int(0, 999_999), 6, '0', STR_PAD_LEFT);

        try {
            Mail::to($user->email)->locale($user->preferredLocale())->send(new SignInCode($code, self::MINUTES));
        } catch (Throwable $exception) {
            // A mail server that is down must not look like a broken page: it is reported, and said.
            report($exception);
            $session->forget("email_code.{$purpose}");

            return __('The code could not be sent. Try again in a while, or ask an administrator.');
        }

        $session->put("email_code.{$purpose}", [
            'user' => $user->getKey(),
            'hash' => $this->hash($code),
            'expires_at' => now()->addMinutes(self::MINUTES)->getTimestamp(),
            'attempts' => 0,
        ]);

        return null;
    }

    /**
     * True once, for the right code: the code is forgotten when it is used, when it expires and after
     * the last attempt.
     */
    public function check(User $user, Session $session, string $purpose, string $code): bool
    {
        $pending = $session->get("email_code.{$purpose}");
        $failures = "email-code-failures:{$user->getKey()}";

        if (RateLimiter::tooManyAttempts($failures, self::FAILURES)) {
            $session->forget("email_code.{$purpose}");

            return false;
        }

        // Keys are compared as text: a driver may hand an id back as a string where the session kept a number.
        if (! is_array($pending) || (string) ($pending['user'] ?? '') !== (string) $user->getKey() || ($pending['expires_at'] ?? 0) < now()->getTimestamp()) {
            $session->forget("email_code.{$purpose}");

            return false;
        }

        if (hash_equals((string) $pending['hash'], $this->hash(preg_replace('/\D/', '', $code) ?? ''))) {
            $session->forget("email_code.{$purpose}");
            RateLimiter::clear($failures);

            return true;
        }

        RateLimiter::hit($failures, 3600);
        $pending['attempts']++;
        $pending['attempts'] >= self::ATTEMPTS ? $session->forget("email_code.{$purpose}") : $session->put("email_code.{$purpose}", $pending);

        return false;
    }

    public function isPending(Session $session, string $purpose): bool
    {
        return is_array($pending = $session->get("email_code.{$purpose}")) && ($pending['expires_at'] ?? 0) >= now()->getTimestamp();
    }

    private function hash(string $code): string
    {
        return hash_hmac('sha256', $code, (string) config('app.key'));
    }
}
