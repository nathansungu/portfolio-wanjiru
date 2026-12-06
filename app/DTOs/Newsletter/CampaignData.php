<?php

namespace App\DTOs\Newsletter;

use App\Models\Campaign;
use App\Models\Subscriber;

final readonly class CampaignData
{
    public function __construct(
        public int $id,
        public string $subject,
        public string $body,
        public string $status,
        public string $statusLabel,
        public int $recipientCount,
        public ?string $sentAt,
        public string $date,
        /** Sent campaigns: active subscribers who joined since it last went out (null for drafts or when not computed). */
        public ?int $newSubscribers = null,
        public ?string $toppedUpAt = null,
    ) {}

    public static function fromModel(Campaign $c, bool $withNewSubscribers = false): self
    {
        $since = $c->reachedUntil();

        return new self(
            $c->id, $c->subject, $c->body, $c->status->value, $c->status->label(),
            $c->recipient_count, $c->sent_at?->format('j M Y, H:i'), $c->created_at->format('j M Y'),
            $withNewSubscribers && $since ? Subscriber::activeSince($since)->count() : null,
            $c->topped_up_at?->format('j M Y, H:i'),
        );
    }

    /**
     * @param  iterable<Campaign>  $campaigns
     * @return list<self>
     */
    public static function collect(iterable $campaigns, bool $withNewSubscribers = false): array
    {
        $out = [];
        foreach ($campaigns as $c) {
            $out[] = self::fromModel($c, $withNewSubscribers);
        }

        return $out;
    }
}
