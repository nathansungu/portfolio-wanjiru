<?php

namespace App\Actions\Newsletter;

use App\Models\Subscriber;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class InviteSubscriber
{
    public function __construct(private SendConfirmation $confirmation) {}

    /**
     * The owner adds someone who asked to join: they get the confirmation email
     * and are only on the list once they click it (consent stays theirs).
     */
    public function handle(string $email): Subscriber
    {
        $subscriber = Subscriber::firstOrNew(['email' => $email]);

        if ($subscriber->isActive()) {
            throw ValidationException::withMessages(['email' => 'This address is already subscribed.']);
        }

        if (! $subscriber->exists) {
            $subscriber->fill(['token' => Str::random(40), 'subscribed_at' => now()])->save();
        }

        if (! $this->confirmation->handle($subscriber, ResendConfirmation::COOLDOWN_MINUTES)) {
            throw ValidationException::withMessages(['email' => 'A confirmation email was already sent to this address in the last 24 hours.']);
        }

        return $subscriber;
    }
}
