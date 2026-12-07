<?php

namespace App\Actions\Booking;

use App\Services\BookingWindow;

/** The owner chooses how many days ahead clients can book online. */
class SetBookingWindow
{
    public function __construct(private BookingWindow $window) {}

    public function handle(int $days): void
    {
        $this->window->setDays($days);
    }
}
