<?php

namespace App\Actions\Newsletter;

use App\Models\Subscriber;

class ResendConfirmation
{
    public const COOLDOWN_MINUTES = 24 * 60;

    public function __construct(private SendConfirmation $confirmation) {}

    /**
     * Owner re-sends the opt-in link (to a pending address, or to someone who
     * unsubscribed and asked to rejoin). Their status does not change until
     * they click it. At most once a day. Returns whether it was sent.
     */
    public function handle(Subscriber $subscriber): bool
    {
        if ($subscriber->isActive()) {
            return false;
        }

        return $this->confirmation->handle($subscriber, self::COOLDOWN_MINUTES);
    }
}
