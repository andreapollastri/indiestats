<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\EmailCodes;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The second step of a sign-in for whoever uses codes by email: the password (or the provider) was
 * right, and the code sent to the mailbox is asked for.
 */
class EmailCodeController extends Controller
{
    public function show(Request $request): Response|RedirectResponse
    {
        if (($user = $this->challenged($request)) === null) {
            return redirect()->route('login');
        }

        return Inertia::render('auth/email-code', [
            'status' => $request->session()->get('status'),
            'pending' => app(EmailCodes::class)->isPending($request->session(), 'login'),
            'email' => preg_replace('/^(.).*(@.*)$/', '$1•••$2', $user->email),
            'minutes' => EmailCodes::MINUTES,
        ]);
    }

    public function store(Request $request, EmailCodes $codes): RedirectResponse
    {
        if (($user = $this->challenged($request)) === null) {
            return redirect()->route('login');
        }

        $data = $request->validate(['code' => ['required', 'string', 'max:12']]);

        if (! $codes->check($user, $request->session(), 'login', $data['code'])) {
            Log::notice('auth.email-code-failed', ['user' => $user->id]);

            // After the last attempt, or once it expired, the code is gone: back to the password.
            if (! $codes->isPending($request->session(), 'login')) {
                $request->session()->forget(['login.id', 'login.remember']);

                return redirect()->route('login')->withErrors(['email' => __('That code no longer works. Sign in again to receive a new one.')]);
            }

            throw ValidationException::withMessages(['code' => __('The code is not right.')]);
        }

        $remember = (bool) $request->session()->pull('login.remember', false);
        $request->session()->forget('login.id');

        Auth::guard('web')->login($user, $remember);
        $request->session()->regenerate();

        return redirect()->intended(config('fortify.home'));
    }

    /**
     * A new code; also the way in by email from the authenticator-app step, for whoever uses both.
     */
    public function resend(Request $request, EmailCodes $codes): RedirectResponse
    {
        if (($user = $this->challenged($request)) === null) {
            return redirect()->route('login');
        }

        if (($problem = $codes->send($user, $request->session(), 'login')) !== null) {
            throw ValidationException::withMessages(['code' => $problem]);
        }

        return redirect()->route('email-code.show')->with('status', __('We sent you a new code.'));
    }

    /**
     * Who passed the first step in this session and still owes the code.
     */
    private function challenged(Request $request): ?User
    {
        $user = User::query()->find($request->session()->get('login.id'));

        return $user !== null && $user->usesEmailCodes() ? $user : null;
    }
}
