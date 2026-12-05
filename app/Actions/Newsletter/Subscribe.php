<?php

namespace App\Actions\Newsletter;

use App\Mail\ConfirmSubscriptionMail;
use App\Models\Subscriber;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class Subscribe
{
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

        $key = 'newsletter-confirm.'.sha1($email);

        if (! RateLimiter::tooManyAttempts($key, 1)) {
            RateLimiter::hit($key, 600);
            Mail::to($email)->queue(new ConfirmSubscriptionMail($subscriber));
        }

        return $subscriber;
    }
}
