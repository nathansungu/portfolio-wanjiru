<?php

namespace App\Listeners;

use App\Enums\UserRole;
use App\Events\AppointmentCancelled;
use App\Mail\AppointmentCancelledOwner;
use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Mail;

/** The owner already knows when she cancels; she only hears about cancellations made by clients. */
class NotifyOwnerOfCancellation implements ShouldQueue
{
    public function handle(AppointmentCancelled $event): void
    {
        if ($event->byOwner) {
            return;
        }

        $ownerEmail = User::where('role', UserRole::Owner)->value('email');

        if ($ownerEmail) {
            Mail::to($ownerEmail)->send(new AppointmentCancelledOwner($event->appointment));
        }
    }
}
