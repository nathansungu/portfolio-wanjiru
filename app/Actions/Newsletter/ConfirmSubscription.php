<?php

namespace App\Actions\Newsletter;

use App\Mail\LeadMagnetMail;
use App\Models\Subscriber;
use App\Services\LeadMagnet;
use Illuminate\Support\Facades\Mail;

class ConfirmSubscription
{
    public function __construct(private LeadMagnet $magnet) {}

    public function handle(Subscriber $subscriber): void
    {
        if ($subscriber->isActive()) {
            return;
        }

        $subscriber->update(['confirmed_at' => now(), 'unsubscribed_at' => null]);

        if ($url = $this->magnet->downloadUrl()) {
            Mail::to($subscriber->email)->queue(new LeadMagnetMail($subscriber, (string) $this->magnet->title(), $url));
        }
    }
}
