<?php

namespace App\DTOs\Newsletter;

final readonly class SaveCampaignData
{
    public function __construct(
        public string $subject,
        public string $body,
    ) {}
}
