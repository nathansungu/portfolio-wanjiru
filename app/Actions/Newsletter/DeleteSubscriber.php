<?php

namespace App\Actions\Newsletter;

use App\Models\Subscriber;

class DeleteSubscriber
{
    /** Erases the address entirely ("forget me" requests). Unsubscribe is the normal opt-out. */
    public function handle(Subscriber $subscriber): void
    {
        $subscriber->delete();
    }
}
