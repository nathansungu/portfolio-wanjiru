<?php

use App\Enums\OrderStatus;
use App\Enums\RequestStatus;
use App\Models\Appointment;
use App\Models\Order;
use App\Models\ServiceRequest;
use App\Models\User;

test('the owner gets counts of what is waiting for the sidebar badges', function () {
    $this->travelTo(now()->setTime(8, 0));
    $owner = User::factory()->owner()->create();

    ServiceRequest::factory()->count(2)->create();
    ServiceRequest::factory()->status(RequestStatus::InReview)->create();

    $at = fn (int $h, int $days = 0) => ['starts_at' => today()->addDays($days)->setTime($h, 0), 'active_slot' => today()->addDays($days)->setTime($h, 0)];
    Appointment::factory()->create($at(10));
    Appointment::factory()->create($at(15));
    Appointment::factory()->cancelled()->create(['starts_at' => today()->setTime(12, 0)]);
    Appointment::factory()->create($at(10, 1));

    Order::factory()->status(OrderStatus::Pending)->create();
    Order::factory()->status(OrderStatus::Paid)->create();

    $this->actingAs($owner)->get(route('admin.dashboard'))->assertInertia(fn ($p) => $p
        ->where('ownerBadges', ['requests' => 2, 'appointments' => 2, 'orders' => 1]));
});

test('clients and guests get no owner badges', function () {
    ServiceRequest::factory()->create();

    $this->get(route('about'))->assertInertia(fn ($p) => $p->where('ownerBadges', null));
    $this->actingAs(User::factory()->create())->get(route('portal.dashboard'))
        ->assertInertia(fn ($p) => $p->where('ownerBadges', null));
});
