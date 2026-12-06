<?php

namespace App\Listeners;

use App\Events\ClientAccountCreated;
use App\Mail\AccountInvite;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;

class SendAccountInvite implements ShouldQueue
{
    public function handle(ClientAccountCreated $event): void
    {
        $user = $event->user;
        $token = Password::broker()->createToken($user);
        $url = route('password.reset', ['token' => $token, 'email' => $user->email]);

        Mail::to($user)->send(new AccountInvite($user, $url));
    }
}
