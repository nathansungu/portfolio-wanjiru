<?php

namespace App\DTOs\Newsletter;

use App\Actions\Newsletter\ResendConfirmation;
use App\Models\Subscriber;

/** Deliberately omits the unsubscribe token: it is a credential. */
final readonly class SubscriberData
{
    public function __construct(
        public int $id,
        public string $email,
        public bool $active,
        public string $status,
        public string $date,
        /** False while active, or within a day of the last confirmation email (ResendConfirmation). */
        public bool $canResendConfirmation = false,
    ) {}

    public static function fromModel(Subscriber $s): self
    {
        $recentlySent = $s->confirmation_sent_at?->gt(now()->subMinutes(ResendConfirmation::COOLDOWN_MINUTES)) ?? false;

        return new self(
            $s->id, $s->email, $s->isActive(), $s->status(), $s->subscribed_at->format('j M Y'),
            ! $s->isActive() && ! $recentlySent,
        );
    }

    /**
     * @param  iterable<Subscriber>  $subscribers
     * @return list<self>
     */
    public static function collect(iterable $subscribers): array
    {
        $out = [];
        foreach ($subscribers as $s) {
            $out[] = self::fromModel($s);
        }

        return $out;
    }
}
