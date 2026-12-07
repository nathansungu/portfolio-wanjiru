<?php

namespace App\Services;

/**
 * How many days ahead clients can book online. The owner picks one of
 * config('booking.horizon_options') on the Booking hours page; until she does,
 * config('booking.horizon_days') applies. AvailabilityService reads it, so the
 * public chips, calendar and booking checks all follow the same window.
 */
class BookingWindow
{
    private const KEY = 'booking.horizon_days';

    public function __construct(private SiteSettings $settings) {}

    public function days(): int
    {
        $stored = (int) $this->settings->get(self::KEY);

        return in_array($stored, $this->options(), true)
            ? $stored
            : (int) config('booking.horizon_days');
    }

    public function setDays(int $days): void
    {
        $this->settings->set(self::KEY, (string) $days);
    }

    /** @return list<int> */
    public function options(): array
    {
        return array_values(array_map('intval', config('booking.horizon_options')));
    }
}
