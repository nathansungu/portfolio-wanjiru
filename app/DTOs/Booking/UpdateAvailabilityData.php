<?php

namespace App\DTOs\Booking;

final readonly class UpdateAvailabilityData
{
    /**
     * @param  list<array{day_of_week: int, enabled: bool, start_hour: int, end_hour: int}>  $days
     */
    public function __construct(public array $days) {}
}
