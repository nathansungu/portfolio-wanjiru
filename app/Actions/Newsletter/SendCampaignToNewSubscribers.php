<?php

namespace App\Actions\Newsletter;

use App\Mail\CampaignMail;
use App\Models\Campaign;
use App\Models\Subscriber;
use Illuminate\Support\Facades\Mail;

class SendCampaignToNewSubscribers
{
    /**
     * Sends an already-sent campaign to subscribers who confirmed after it last
     * went out, so nobody receives it twice. The moment is claimed with a
     * conditional update, so a double click cannot send twice either.
     * Returns how many were emailed (0 if nobody is new), or null if the
     * campaign is a draft or another send claimed it first.
     */
    public function handle(Campaign $campaign): ?int
    {
        $since = $campaign->reachedUntil();

        if ($campaign->isDraft() || $since === null) {
            return null;
        }

        $now = now();
        $ids = Subscriber::activeSince($since)->where('confirmed_at', '<=', $now)->pluck('id');

        if ($ids->isEmpty()) {
            return 0;
        }

        $claimed = Campaign::whereKey($campaign->id)
            ->where(fn ($q) => $campaign->topped_up_at === null
                ? $q->whereNull('topped_up_at')
                : $q->where('topped_up_at', $campaign->topped_up_at))
            ->update(['topped_up_at' => $now, 'recipient_count' => $campaign->recipient_count + $ids->count()]);

        if ($claimed === 0) {
            return null;
        }

        $campaign->refresh();
        $perMinute = max(1, (int) config('mail.campaign_per_minute', 30));
        $n = 0;

        Subscriber::whereIn('id', $ids)->chunkById(200, function ($subscribers) use ($campaign, $perMinute, &$n) {
            foreach ($subscribers as $subscriber) {
                Mail::to($subscriber->email)->later(now()->addMinutes(intdiv($n++, $perMinute)), new CampaignMail($campaign, $subscriber));
            }
        });

        return $ids->count();
    }
}
