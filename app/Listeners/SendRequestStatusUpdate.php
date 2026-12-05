<?php

namespace App\Listeners;

use App\Events\ServiceRequestStatusChanged;
use App\Mail\ServiceRequestStatusUpdated;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Mail;

class SendRequestStatusUpdate implements ShouldQueue
{
    public function handle(ServiceRequestStatusChanged $event): void
    {
        Mail::to($event->request->user)->send(new ServiceRequestStatusUpdated($event->request));
    }
}
