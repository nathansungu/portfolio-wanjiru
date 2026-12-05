<?php

namespace App\Listeners;

use App\Http\Middleware\RequireEmailTwoFactor;
use Illuminate\Auth\Events\Verified;

/**
 * Clicking the emailed verification link proves control of the mailbox, which
 * is exactly what the emailed login code proves. So for the signed-in user who
 * just verified, skip the code page instead of bouncing them to it.
 */
class PassTwoFactorOnEmailVerified
{
    public function handle(Verified $event): void
    {
        $request = request();

        if ($request->hasSession() && $request->user()?->is($event->user)) {
            $request->session()->put(RequireEmailTwoFactor::SESSION_KEY, $event->user->getKey());
        }
    }
}
