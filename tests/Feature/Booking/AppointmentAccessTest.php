<?php

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\User;

test('a client sees only their own appointments in the portal', function () {
    $me = User::factory()->create();
    $mine = Appointment::factory()->for($me)->create(['email' => $me->email]);
    Appointment::factory()->for(User::factory())->create(['starts_at' => now()->addDays(5)->setTime(11, 0), 'active_slot' => now()->addDays(5)->setTime(11, 0)]);

    $this->actingAs($me)->get(route('portal.dashboard'))
        ->assertInertia(fn ($page) => $page->has('appointments', 1)->where('appointments.0.id', $mine->id));
});

test('a client can cancel their own appointment and the slot is freed', function () {
    $me = User::factory()->create();
    $a = Appointment::factory()->for($me)->create();

    $this->actingAs($me)->post(route('portal.appointments.cancel', $a))->assertRedirect();

    $a->refresh();
    expect($a->status)->toBe(AppointmentStatus::Cancelled)
        ->and($a->active_slot)->toBeNull()
        ->and($a->cancelled_at)->not->toBeNull();
});

test('a client cannot cancel someone elses appointment', function () {
    $other = Appointment::factory()->for(User::factory())->create();

    $this->actingAs(User::factory()->create())
        ->post(route('portal.appointments.cancel', $other))->assertForbidden();

    expect($other->fresh()->status)->toBe(AppointmentStatus::Confirmed);
});

test('past or already cancelled appointments cannot be cancelled', function () {
    $me = User::factory()->create();
    $past = Appointment::factory()->for($me)->create(['starts_at' => now()->subDay(), 'active_slot' => now()->subDay()]);
    $cancelled = Appointment::factory()->for($me)->cancelled()->create();

    $this->actingAs($me)->post(route('portal.appointments.cancel', $past))->assertForbidden();
    $this->actingAs($me)->post(route('portal.appointments.cancel', $cancelled))->assertForbidden();
});

test('guests cannot cancel', function () {
    $a = Appointment::factory()->create();

    $this->post(route('portal.appointments.cancel', $a))->assertRedirect(route('login'));
});

test('the owner can list and cancel any appointment', function () {
    $owner = User::factory()->owner()->create();
    $a = Appointment::factory()->for(User::factory())->create();

    $this->actingAs($owner)->get(route('admin.appointments.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->has('upcoming', 1));

    $this->actingAs($owner)->post(route('admin.appointments.cancel', $a))->assertRedirect();
    expect($a->fresh()->status)->toBe(AppointmentStatus::Cancelled);
});

test('clients cannot use the admin appointment routes', function () {
    $client = User::factory()->create();
    $a = Appointment::factory()->create();

    $this->actingAs($client)->get(route('admin.appointments.index'))->assertForbidden();
    $this->actingAs($client)->post(route('admin.appointments.cancel', $a))->assertForbidden();
});
