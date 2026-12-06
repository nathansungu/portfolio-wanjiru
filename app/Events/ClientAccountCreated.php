<?php

namespace App\Events;

use App\Models\User;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/** The owner created a client account; the client is invited to set a password. */
class ClientAccountCreated
{
    use Dispatchable, SerializesModels;

    public function __construct(public User $user) {}
}
