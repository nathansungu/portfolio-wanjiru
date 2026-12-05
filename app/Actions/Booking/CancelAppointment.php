<?php

namespace App\Actions\Booking;

use App\Enums\AppointmentStatus;
use App\Events\AppointmentCancelled;
use App\Models\Appointment;
use App\Models\User;

class CancelAppointment
{
    /**
     * Cancels a confirmed appointment and frees its slot. The conditional update
     * means a double submit cancels (and emails) only once.
     */
    public function handle(Appointment $appointment, User $cancelledBy): bool
    {
        $cancelled = Appointment::whereKey($appointment->id)
            ->where('status', AppointmentStatus::Confirmed)
            ->update([
                'status' => AppointmentStatus::Cancelled,
                'cancelled_at' => now(),
                // Frees the slot for someone else.
                'active_slot' => null,
            ]) === 1;

        if ($cancelled) {
            $appointment->refresh();
            AppointmentCancelled::dispatch($appointment, $cancelledBy->isOwner());
        }

        return $cancelled;
    }
}
