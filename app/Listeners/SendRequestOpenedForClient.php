<?php

namespace App\Listeners;

use App\Events\ServiceRequestSubmitted;
use App\Mail\ServiceRequestOpened;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Mail;

/**
 * A client who submits a request sees it in their portal. One the owner opened
 * for them gets an email instead, since they did nothing themselves.
 */
class SendRequestOpenedForClient implements ShouldQueue
{
    public function handle(ServiceRequestSubmitted $event): void
    {
        $request = $event->request;
        $user = $request->user;

        if (! $request->wasRecordedByOwner() || ! $user) {
            return;
        }

        Mail::to($user)->send(new ServiceRequestOpened($request));
    }
}
