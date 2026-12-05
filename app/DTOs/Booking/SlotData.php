<?php

namespace App\DTOs\Booking;

final readonly class SlotData
{
    public function __construct(
        public string $time,
        public bool $available,
    ) {}
}
