<?php

namespace App\Actions\Booking;

use App\Models\BlockedDate;
use Carbon\CarbonInterface;

class BlockDate
{
    public function handle(CarbonInterface $date): BlockedDate
    {
        return BlockedDate::firstOrCreate(['date' => $date->toDateString()]);
    }
}
