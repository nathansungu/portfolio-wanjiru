<?php

namespace App\Actions\Newsletter;

use App\Models\Subscriber;
use Illuminate\Support\Str;

class Subscribe
{
    public function __construct(private SendConfirmation $confirmation) {}

    /**
     * Double opt-in: nobody is added to the list until the owner of the
     * address clicks the emailed link. Already-confirmed addresses get nothing
     * (no mail bombing, no information leak). Re-sends to a pending address
     * are limited to one per 10 minutes so the form cannot be used to spam
     * someone else's inbox.
     */
    public function handle(string $email): Subscriber
    {
        $subscriber = Subscriber::firstOrNew(['email' => $email]);

        if (! $subscriber->exists) {
            $subscriber->token = Str::random(40);
            $subscriber->subscribed_at = now();
        }

        if ($subscriber->isActive()) {
            return $subscriber;
        }

        // A previously unsubscribed address must confirm again.
        if ($subscriber->unsubscribed_at !== null) {
            $subscriber->unsubscribed_at = null;
            $subscriber->confirmed_at = null;
            $subscriber->subscribed_at = now();
        }

        $subscriber->save();

        $this->confirmation->handle($subscriber, cooldownMinutes: 10);

        return $subscriber;
    }
}
