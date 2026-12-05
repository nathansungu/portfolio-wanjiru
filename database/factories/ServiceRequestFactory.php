<?php

namespace Database\Factories;

use App\Enums\RequestStatus;
use App\Models\Service;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ServiceRequest>
 */
class ServiceRequestFactory extends Factory
{
    public function definition(): array
    {
        $service = Service::factory();

        return [
            'user_id' => User::factory(),
            'service_id' => $service,
            'service_name' => fn (array $a) => Service::find($a['service_id'])->name,
            'price_kes' => fn (array $a) => Service::find($a['service_id'])->price_kes,
            'notes' => null,
            'status' => RequestStatus::Submitted,
        ];
    }

    public function status(RequestStatus $status): static
    {
        return $this->state(fn () => ['status' => $status]);
    }
}
