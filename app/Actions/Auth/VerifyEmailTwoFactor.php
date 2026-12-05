<?php

namespace App\Actions\Auth;

use App\Http\Middleware\RequireEmailTwoFactor;
use App\Models\User;
use App\Services\EmailTwoFactor;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class VerifyEmailTwoFactor
{
    public function __construct(private EmailTwoFactor $codes) {}

    /** @throws ValidationException when the code is wrong, expired or used up */
    public function handle(Request $request, User $user, string $code): void
    {
        if (! $this->codes->verify($user, $code)) {
            throw ValidationException::withMessages(['code' => 'That code is wrong or has expired. Request a new one.']);
        }

        $request->session()->regenerate();
        $request->session()->put(RequireEmailTwoFactor::SESSION_KEY, $user->id);
    }
}
