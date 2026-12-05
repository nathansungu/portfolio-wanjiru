<?php

namespace App\Actions\Newsletter;

use App\Models\Campaign;

class DeleteCampaign
{
    /** Only drafts can be deleted; a sent campaign is a record of what subscribers received. */
    public function handle(Campaign $campaign): void
    {
        abort_unless($campaign->isDraft(), 422, 'A sent campaign cannot be deleted.');

        $campaign->delete();
    }
}
