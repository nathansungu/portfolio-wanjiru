<?php

namespace App\DTOs\Booking;

use App\Models\BlockedDate;

final readonly class BlockedDateData
{
    public function __construct(
        public int $id,
        public string $date,
        public string $label,
    ) {}

    public static function fromModel(BlockedDate $b): self
    {
        return new self($b->id, $b->date->format('Y-m-d'), $b->date->format('D j M Y'));
    }
}
