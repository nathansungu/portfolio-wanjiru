<?php

namespace App\Listeners;

use App\Enums\UserRole;
use App\Events\AppointmentBooked;
use App\Mail\AppointmentBookedOwner;
use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Mail;

class NotifyOwnerOfAppointment implements ShouldQueue
{
    public function handle(AppointmentBooked $event): void
    {
        // The owner created it herself, so there is nothing to tell her.
        if ($event->appointment->wasRecordedByOwner()) {
            return;
        }

        $ownerEmail = User::where('role', UserRole::Owner)->value('email');

        if ($ownerEmail) {
            Mail::to($ownerEmail)->send(new AppointmentBookedOwner($event->appointment));
        }
    }
}
