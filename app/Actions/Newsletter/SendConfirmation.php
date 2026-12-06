<?php

namespace App\Actions\Newsletter;

use App\Mail\ConfirmSubscriptionMail;
use App\Models\Subscriber;
use Illuminate\Support\Facades\Mail;

class SendConfirmation
{
    /**
     * Emails the double opt-in link unless one went out in the last
     * $cooldownMinutes, so neither the public form nor the owner can flood an
     * inbox. Returns whether an email was queued.
     */
    public function handle(Subscriber $subscriber, int $cooldownMinutes): bool
    {
        if ($subscriber->confirmation_sent_at?->gt(now()->subMinutes($cooldownMinutes))) {
            return false;
        }

        $subscriber->forceFill(['confirmation_sent_at' => now()])->save();
        Mail::to($subscriber->email)->queue(new ConfirmSubscriptionMail($subscriber));

        return true;
    }
}
