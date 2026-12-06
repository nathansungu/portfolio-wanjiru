<?php

namespace App\Actions\Newsletter;

use App\Mail\CampaignMail;
use App\Models\Campaign;
use App\Models\User;
use Illuminate\Support\Facades\Mail;

class SendCampaignTest
{
    /** Emails a "[Test]" copy to the owner only, so she can check it on her phone first. */
    public function handle(Campaign $campaign, User $owner): void
    {
        Mail::to($owner->email)->queue(new CampaignMail($campaign));
    }
}
