<?php

namespace App\Listeners;

use App\Events\AppointmentCancelled;
use App\Mail\AppointmentCancellation;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Mail;

class SendAppointmentCancellation implements ShouldQueue
{
    public function handle(AppointmentCancelled $event): void
    {
        Mail::to($event->appointment->email)
            ->send(new AppointmentCancellation($event->appointment, $event->byOwner));
    }
}
