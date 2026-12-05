<?php

namespace App\Actions\Booking;

use App\DTOs\Booking\UpdateAvailabilityData;
use App\Models\AvailabilityRule;
use Illuminate\Support\Facades\DB;

class UpdateAvailability
{
    public function handle(UpdateAvailabilityData $data): void
    {
        DB::transaction(function () use ($data) {
            foreach ($data->days as $day) {
                AvailabilityRule::updateOrCreate(
                    ['day_of_week' => $day['day_of_week']],
                    [
                        'enabled' => $day['enabled'],
                        'start_hour' => $day['start_hour'],
                        'end_hour' => $day['end_hour'],
                    ],
                );
            }
        });
    }
}
