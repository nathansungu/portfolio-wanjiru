<?php

namespace App\Actions\Booking;

use App\Models\BlockedDate;

class UnblockDate
{
    public function handle(BlockedDate $blockedDate): void
    {
        $blockedDate->delete();
    }
}
