<?php

namespace App\Actions\Newsletter;

use App\DTOs\Newsletter\SaveCampaignData;
use App\Models\Campaign;
use App\Services\HtmlSanitizer;

class SaveCampaign
{
    public function __construct(private HtmlSanitizer $sanitizer) {}

    /** The body is sanitized before storage, exactly like blog posts. Sent campaigns are immutable. */
    public function handle(SaveCampaignData $data, ?Campaign $campaign = null): Campaign
    {
        $campaign ??= new Campaign;

        abort_if($campaign->exists && ! $campaign->isDraft(), 422, 'A sent campaign cannot be edited.');

        $campaign->subject = $data->subject;
        $campaign->body = $this->sanitizer->clean($data->body);
        $campaign->save();

        return $campaign;
    }
}
