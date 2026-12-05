<?php

namespace App\Actions\Auth;

use App\Models\User;
use App\Services\EmailTwoFactor;
use Illuminate\Support\Facades\RateLimiter;

class SendEmailTwoFactorCode
{
    public function __construct(private EmailTwoFactor $codes) {}

    /** At most three emails per minute per user. Returns false when throttled. */
    public function handle(User $user): bool
    {
        $key = 'two-factor-email-send.'.$user->id;

        if (RateLimiter::tooManyAttempts($key, 3)) {
            return false;
        }

        RateLimiter::hit($key, 60);
        $this->codes->issue($user);

        return true;
    }
}
