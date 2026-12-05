<?php

namespace App\DTOs\Booking;

final readonly class DayData
{
    public function __construct(
        public string $date,
        public string $label,
        public bool $hasFree,
    ) {}
}
