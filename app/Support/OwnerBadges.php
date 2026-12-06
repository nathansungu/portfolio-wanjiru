<?php

namespace App\Support;

use App\Enums\AppointmentStatus;
use App\Enums\OrderStatus;
use App\Enums\RequestStatus;
use App\Models\Appointment;
use App\Models\Order;
use App\Models\ServiceRequest;

/**
 * Counts shown as badges on the owner's "Work" sidebar links: what is waiting
 * for her. Three cheap COUNT queries, only ever run for the owner.
 */
final class OwnerBadges
{
    /** @return array{requests: int, appointments: int, orders: int} */
    public static function counts(): array
    {
        return [
            // New requests she has not picked up yet.
            'requests' => ServiceRequest::where('status', RequestStatus::Submitted)->count(),
            // Confirmed appointments today (Africa/Nairobi).
            'appointments' => Appointment::where('status', AppointmentStatus::Confirmed)
                ->whereBetween('starts_at', [today(), today()->endOfDay()])
                ->count(),
            // Orders still waiting for payment.
            'orders' => Order::where('status', OrderStatus::Pending)->count(),
        ];
    }
}
