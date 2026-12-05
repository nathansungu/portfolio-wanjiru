<?php

namespace App\Events;

use App\Models\Appointment;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class AppointmentCancelled
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public Appointment $appointment,
        /** True when the owner cancelled; false when the client cancelled their own booking. */
        public bool $byOwner,
    ) {}
}
