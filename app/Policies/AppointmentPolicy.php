<?php

namespace App\Policies;

use App\Models\Appointment;
use App\Models\User;

class AppointmentPolicy
{
    /** Owner sees everything; a client only their own. */
    public function view(User $user, Appointment $appointment): bool
    {
        return $user->isOwner() || $appointment->user_id === $user->id;
    }

    public function cancel(User $user, Appointment $appointment): bool
    {
        return $this->view($user, $appointment) && $appointment->isCancellable();
    }
}
