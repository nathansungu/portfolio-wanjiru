<?php

namespace App\DTOs\Booking;

use App\Models\AvailabilityRule;
use Carbon\Carbon;

final readonly class AvailabilityRuleData
{
    public function __construct(
        public int $dayOfWeek,
        public string $label,
        public bool $enabled,
        public int $startHour,
        public int $endHour,
    ) {}

    public static function fromModel(AvailabilityRule $r): self
    {
        return new self(
            dayOfWeek: $r->day_of_week,
            label: Carbon::now()->startOfWeek(Carbon::SUNDAY)->addDays($r->day_of_week)->format('l'),
            enabled: $r->enabled,
            startHour: $r->start_hour,
            endHour: $r->end_hour,
        );
    }
}
