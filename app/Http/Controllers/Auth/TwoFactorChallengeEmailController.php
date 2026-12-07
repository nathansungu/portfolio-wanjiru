<?php

namespace App\Http\Controllers\Auth;

use App\Actions\Auth\CompleteTwoFactorLoginWithEmail;
use App\Actions\Auth\SendEmailTwoFactorCode;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\TwoFactorEmailChallengeRequest;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Laravel\Fortify\Contracts\TwoFactorLoginResponse;
use Laravel\Fortify\Http\Requests\TwoFactorLoginRequest;

/**
 * "Other options → Email me a code" on the authenticator-app challenge. Only
 * works mid-login (after a correct password), for any user.
 */
class TwoFactorChallengeEmailController extends Controller
{
    public function send(TwoFactorLoginRequest $request, SendEmailTwoFactorCode $send): RedirectResponse
    {
        if (! $request->hasChallengedUser()) {
            return redirect()->route('login');
        }

        $sent = $send->handle($request->challengedUser());

        Inertia::flash('toast', $sent
            ? ['type' => 'success', 'message' => 'We emailed you a code.']
            : ['type' => 'info', 'message' => 'A code was just sent. Please wait a minute before asking for another.']);

        return back();
    }

    public function verify(TwoFactorEmailChallengeRequest $request, CompleteTwoFactorLoginWithEmail $action): TwoFactorLoginResponse
    {
        $action->handle($request);

        return app(TwoFactorLoginResponse::class);
    }
}
