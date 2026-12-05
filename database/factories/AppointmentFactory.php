<?php

namespace Database\Factories;

use App\Enums\AppointmentStatus;
use App\Enums\AppointmentType;
use App\Enums\MeetingMode;
use App\Models\Appointment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Appointment>
 */
class AppointmentFactory extends Factory
{
    public function definition(): array
    {
        $startsAt = now()->addDays(3)->setTime(10, 0);

        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => null,
            'type' => AppointmentType::IntroCall,
            'duration_minutes' => 30,
            'mode' => MeetingMode::Video,
            'starts_at' => $startsAt,
            'active_slot' => $startsAt,
            'status' => AppointmentStatus::Confirmed,
            'wants_reminders' => true,
        ];
    }

    public function cancelled(): static
    {
        return $this->state(fn () => [
            'status' => AppointmentStatus::Cancelled,
            'active_slot' => null,
            'cancelled_at' => now(),
        ]);
    }
}
