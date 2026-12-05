<?php

namespace App\Actions\Newsletter;

use App\Models\Subscriber;

class Unsubscribe
{
    public function handle(Subscriber $subscriber): void
    {
        if ($subscriber->isActive()) {
            $subscriber->update(['unsubscribed_at' => now()]);
        }
    }
}
