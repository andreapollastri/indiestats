<?php

namespace App\Http\Controllers\Auth;

use App\Audit\Audit;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Laravel\Passkeys\Actions\GenerateVerificationOptions;
use Laravel\Passkeys\Actions\VerifyPasskey;
use Laravel\Passkeys\Exceptions\InvalidPasskeyException;
use Laravel\Passkeys\Http\Requests\PasskeyVerificationRequest;
use Laravel\Passkeys\Support\WebAuthn;

/**
 * A passkey or a security key as the second factor: the password was right, and one of the passkeys
 * of that same account is asked for — only those, never somebody else's.
 */
class PasskeyChallengeController extends Controller
{
    /** Where the person who typed the right password waits in the session (Fortify's keys). */
    private const string USER = 'login.id';

    private const string REMEMBER = 'login.remember';

    public function options(Request $request, GenerateVerificationOptions $generate): JsonResponse
    {
        $user = $this->challenged($request);

        if ($user === null || ! $user->passkeys()->exists()) {
            return response()->json(['message' => __('Sign in again to go on.')], 409);
        }

        $options = $generate($user);

        // The key the package's verification request reads the challenge back from.
        $request->session()->put('passkey.verification_options', WebAuthn::toJson($options));

        return response()->json(['options' => WebAuthn::toBrowserArray($options)]);
    }

    public function store(PasskeyVerificationRequest $request, VerifyPasskey $verify): JsonResponse
    {
        $user = $this->challenged($request);

        if ($user === null) {
            throw ValidationException::withMessages(['credential' => __('Sign in again to go on.')]);
        }

        try {
            $verify($request->credential(), $request->verificationOptions(), $user);
        } catch (InvalidPasskeyException $exception) {
            Audit::access('auth.two-factor-failed', $user, ['method' => 'passkey']);

            throw ValidationException::withMessages(['credential' => $exception->getMessage()]);
        }

        $remember = (bool) $request->session()->pull(self::REMEMBER, false);
        $request->session()->forget(self::USER);

        Auth::guard('web')->login($user, $remember);
        $request->session()->regenerate();

        return response()->json(['redirect' => redirect()->intended(route('dashboard'))->getTargetUrl()]);
    }

    /**
     * Who typed the right password in this session and still owes the second factor.
     */
    private function challenged(Request $request): ?User
    {
        $id = $request->session()->get(self::USER);

        return $id === null ? null : User::query()->find($id);
    }
}
