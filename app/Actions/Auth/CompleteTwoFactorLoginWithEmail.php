<?php

namespace App\Actions\Auth;

use App\Http\Middleware\RequireEmailTwoFactor;
use App\Http\Requests\Auth\TwoFactorEmailChallengeRequest;
use App\Services\EmailTwoFactor;
use Illuminate\Contracts\Auth\StatefulGuard;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Events\TwoFactorAuthenticationFailed;
use Laravel\Fortify\Events\ValidTwoFactorAuthenticationCodeProvided;

/**
 * Finishes a login that stopped at the authenticator-app challenge, using an
 * emailed code instead of the app. Mirrors Fortify's own challenge step: on a
 * valid code the pending login is cleared, the user is signed in (honouring
 * "remember me") and the session is regenerated.
 */
class CompleteTwoFactorLoginWithEmail
{
    public function __construct(
        private EmailTwoFactor $codes,
        private StatefulGuard $guard,
    ) {}

    /** @throws ValidationException when the code is wrong, expired or used up */
    public function handle(TwoFactorEmailChallengeRequest $request): void
    {
        $user = $request->challengedUser();

        if (! $this->codes->verify($user, $request->code())) {
            event(new TwoFactorAuthenticationFailed($user));

            throw ValidationException::withMessages(['code' => 'That code is wrong or has expired. Request a new one.']);
        }

        $request->session()->forget('login.id');
        event(new ValidTwoFactorAuthenticationCodeProvided($user));

        $this->guard->login($user, $request->remember());
        $request->session()->regenerate();
        $request->session()->put(RequireEmailTwoFactor::SESSION_KEY, $user->id);
    }
}
