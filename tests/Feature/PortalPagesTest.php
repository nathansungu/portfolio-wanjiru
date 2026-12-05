<?php

use App\Models\Appointment;
use App\Models\Order;
use App\Models\ServiceRequest;
use App\Models\User;

test('each account section renders for a client with only their own data', function () {
    $client = User::factory()->create();
    Order::factory()->for($client)->count(2)->create();
    Order::factory()->create();
    Appointment::factory()->for($client)->create(['starts_at' => now()->addDays(2)->setTime(10, 0), 'active_slot' => now()->addDays(2)->setTime(10, 0)->toDateTimeString()]);
    Appointment::factory()->create(['starts_at' => now()->addDays(3)->setTime(11, 0), 'active_slot' => now()->addDays(3)->setTime(11, 0)->toDateTimeString()]);
    ServiceRequest::factory()->for($client)->create();
    ServiceRequest::factory()->create();

    $this->actingAs($client)->get(route('portal.orders.index'))->assertOk()
        ->assertInertia(fn ($p) => $p->component('portal/orders')->has('orders', 2)->has('page'));
    $this->actingAs($client)->get(route('portal.library.index'))->assertOk()
        ->assertInertia(fn ($p) => $p->component('portal/library')->has('library', 0));
    $this->actingAs($client)->get(route('portal.requests.index'))->assertOk()
        ->assertInertia(fn ($p) => $p->component('portal/requests')->has('requests', 1));
    $this->actingAs($client)->get(route('portal.appointments.index'))->assertOk()
        ->assertInertia(fn ($p) => $p->component('portal/appointments')->has('appointments', 1));
    $this->actingAs($client)->get(route('portal.dashboard'))->assertOk();
});

test('the account sections need a login', function () {
    foreach (['portal.orders.index', 'portal.library.index', 'portal.requests.index', 'portal.appointments.index'] as $name) {
        $this->get(route($name))->assertRedirect(route('login'));
    }
});

test('orders are paginated', function () {
    $client = User::factory()->create();
    Order::factory()->for($client)->count(17)->create();

    $this->actingAs($client)->get(route('portal.orders.index'))->assertInertia(fn ($p) => $p->has('orders', 15)->where('page.total', 17));
});
