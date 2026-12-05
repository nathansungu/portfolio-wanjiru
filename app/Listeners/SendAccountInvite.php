<?php

namespace App\Listeners;

use App\Events\ManualOrderCreated;
use App\Mail\AccountInvite;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;

/** A client the owner created while recording an order sets their own password; we never email one. */
class SendAccountInvite implements ShouldQueue
{
    public function handle(ManualOrderCreated $event): void
    {
        $user = $event->order->user;

        if (! $event->accountCreated || ! $user) {
            return;
        }

        $token = Password::broker()->createToken($user);
        $url = route('password.reset', ['token' => $token, 'email' => $user->email]);

        Mail::to($user)->send(new AccountInvite($user, $url));
    }
}
