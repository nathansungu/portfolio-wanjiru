<?php

namespace App\Actions\Newsletter;

use App\Enums\CampaignStatus;
use App\Models\Campaign;

class DuplicateCampaign
{
    /** A new draft with the same subject and body: the safe way to "send it again" (she reviews it first). */
    public function handle(Campaign $campaign): Campaign
    {
        return Campaign::create([
            'subject' => $campaign->subject,
            'body' => $campaign->body, // already sanitized when the original was saved
            'status' => CampaignStatus::Draft,
            'recipient_count' => 0,
        ]);
    }
}
