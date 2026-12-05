<?php

namespace App\DTOs\Booking;

use App\Enums\AppointmentType;
use App\Enums\MeetingMode;
use Carbon\CarbonImmutable;

final readonly class BookAppointmentData
{
    public function __construct(
        public string $name,
        public string $email,
        public ?string $phone,
        public AppointmentType $type,
        public MeetingMode $mode,
        public CarbonImmutable $startsAt,
        public ?string $notes,
        public bool $wantsReminders,
    ) {}
}
