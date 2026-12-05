<?php

namespace App\DTOs\Newsletter;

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
    ) {}

    public static function fromModel(Subscriber $s): self
    {
        return new self($s->id, $s->email, $s->isActive(), $s->status(), $s->subscribed_at->format('j M Y'));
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
