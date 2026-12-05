<?php

namespace App\Actions\Newsletter;

use App\Enums\CampaignStatus;
use App\Mail\CampaignMail;
use App\Models\Campaign;
use App\Models\Subscriber;
use Illuminate\Support\Facades\Mail;

class SendCampaign
{
    /**
     * Sends once. The draft is claimed with a conditional update, so a double
     * click or a retry can never email the list twice. Returns the number of
     * recipients, or null if the campaign had already been sent.
     */
    public function handle(Campaign $campaign): ?int
    {
        $count = Subscriber::active()->count();

        $claimed = Campaign::whereKey($campaign->id)
            ->where('status', CampaignStatus::Draft->value)
            ->update(['status' => CampaignStatus::Sent->value, 'sent_at' => now(), 'recipient_count' => $count]);

        if ($claimed === 0) {
            return null;
        }

        $campaign->refresh();

        // Spread the sends so a provider's per-minute limit (Gmail SMTP is tight) is not hit.
        $perMinute = max(1, (int) config('mail.campaign_per_minute', 30));
        $n = 0;

        Subscriber::active()->chunkById(200, function ($subscribers) use ($campaign, $perMinute, &$n) {
            foreach ($subscribers as $subscriber) {
                Mail::to($subscriber->email)->later(now()->addMinutes(intdiv($n++, $perMinute)), new CampaignMail($campaign, $subscriber));
            }
        });

        return $count;
    }
}
