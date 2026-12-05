<?php

namespace App\DTOs\Newsletter;

use App\Models\Campaign;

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
    ) {}

    public static function fromModel(Campaign $c): self
    {
        return new self(
            $c->id, $c->subject, $c->body, $c->status->value, $c->status->label(),
            $c->recipient_count, $c->sent_at?->format('j M Y, H:i'), $c->created_at->format('j M Y'),
        );
    }

    /**
     * @param  iterable<Campaign>  $campaigns
     * @return list<self>
     */
    public static function collect(iterable $campaigns): array
    {
        $out = [];
        foreach ($campaigns as $c) {
            $out[] = self::fromModel($c);
        }

        return $out;
    }
}
