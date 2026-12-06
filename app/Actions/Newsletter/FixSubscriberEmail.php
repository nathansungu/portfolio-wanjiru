<?php

namespace App\Actions\Newsletter;

use App\Models\Subscriber;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class FixSubscriberEmail
{
    public function __construct(private SendConfirmation $confirmation) {}

    /**
     * Consent belongs to an address, so a corrected address is invited fresh
     * (it must confirm) and the wrong one is removed. Unsubscribed people are
     * left alone: they opted out.
     */
    public function handle(Subscriber $subscriber, string $email): Subscriber
    {
        if ($subscriber->unsubscribed_at !== null) {
            throw ValidationException::withMessages(['email' => 'This person unsubscribed, so their address cannot be changed.']);
        }

        if (Subscriber::where('email', $email)->exists()) {
            throw ValidationException::withMessages(['email' => 'That address is already on the list.']);
        }

        $fresh = Subscriber::create(['email' => $email, 'token' => Str::random(40), 'subscribed_at' => now()]);
        $subscriber->delete();
        $this->confirmation->handle($fresh, cooldownMinutes: 0);

        return $fresh;
    }
}
