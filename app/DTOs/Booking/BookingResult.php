<?php

namespace App\DTOs\Booking;

use App\Models\Appointment;

final readonly class BookingResult
{
    public function __construct(
        public Appointment $appointment,
        public bool $accountCreated,
    ) {}
}
