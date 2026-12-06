<?php

use App\Enums\AppointmentStatus;
use App\Enums\UserRole;
use App\Mail\AppointmentBookedOwner;
use App\Mail\AppointmentCancellation;
use App\Mail\AppointmentConfirmed;
use App\Models\Appointment;
use App\Models\BlockedDate;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Mail;

/**
 * A Monday 08:00 in Nairobi, so "same day, outside hours" is predictable.
 * Computed once: the tests travel to it, after which "next monday" would move.
 */
function frozenMonday(): CarbonImmutable
{
    static $monday = null;

    return $monday ??= CarbonImmutable::parse('next monday 08:00', 'Africa/Nairobi');
}

/** Defaults to the first client (the one made in beforeEach). */
function ownerBookingPayload(array $o = []): array
{
    return array_merge([
        'user_id' => User::where('role', UserRole::Client)->orderBy('id')->value('id'), 'phone' => '0712345678',
        'type' => 'tax-review', 'mode' => 'phone',
        'date' => frozenMonday()->format('Y-m-d'), 'time' => '10:00',
        'notes' => 'Called in', 'wants_reminders' => true,
    ], $o);
}

beforeEach(function () {
    $this->travelTo(frozenMonday());
    $this->owner = User::factory()->owner()->create();
    $this->client = User::factory()->create(['name' => 'Grace Njeri', 'email' => 'grace@example.test']);
});

test('the owner sees the new appointment form', function () {
    Appointment::factory()->create(['starts_at' => frozenMonday()->setTime(11, 0), 'active_slot' => frozenMonday()->setTime(11, 0)]);

    $this->actingAs($this->owner)->get(route('admin.appointments.create'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('admin/appointments/create')
            ->has('types')
            ->has('modes')
            ->where('booked', [frozenMonday()->setTime(11, 0)->format('Y-m-d H:i')]));
});

test('the owner can book a client in, who gets the normal confirmation', function () {
    Mail::fake();

    $this->actingAs($this->owner)
        ->post(route('admin.appointments.store'), ownerBookingPayload())
        ->assertRedirect(route('admin.appointments.index'));

    $appointment = Appointment::sole();

    expect($appointment->user_id)->toBe($this->client->id)
        ->and($appointment->name)->toBe('Grace Njeri')
        ->and($appointment->email)->toBe('grace@example.test')
        ->and($appointment->recorded_by)->toBe($this->owner->id)
        ->and($appointment->status)->toBe(AppointmentStatus::Confirmed)
        ->and($appointment->wants_reminders)->toBeTrue();

    Mail::assertQueued(AppointmentConfirmed::class, fn ($m) => $m->hasTo('grace@example.test') && $m->setPasswordUrl === null);
    Mail::assertNotQueued(AppointmentBookedOwner::class);
});

test('the confirmation says the owner booked it', function () {
    $this->actingAs($this->owner)->post(route('admin.appointments.store'), ownerBookingPayload());

    $html = (new AppointmentConfirmed(Appointment::sole()))->render();

    expect($html)->toContain('has booked this appointment for you');
});

test('the owner may book same-day, outside working hours and on a blocked day', function () {
    Mail::fake();
    BlockedDate::create(['date' => frozenMonday()->addDay()->toDateString()]);

    $this->actingAs($this->owner)->post(route('admin.appointments.store'), ownerBookingPayload(['time' => '19:00']))
        ->assertSessionHasNoErrors();
    $this->actingAs($this->owner)->post(route('admin.appointments.store'), ownerBookingPayload([
        'date' => frozenMonday()->addDay()->format('Y-m-d'), 'time' => '13:00',
    ]))->assertSessionHasNoErrors();

    expect(Appointment::count())->toBe(2);
});

test('the owner can never double-book, book in the past or off the hour', function () {
    Appointment::factory()->create(['starts_at' => frozenMonday()->setTime(10, 0), 'active_slot' => frozenMonday()->setTime(10, 0)]);

    $this->actingAs($this->owner)->post(route('admin.appointments.store'), ownerBookingPayload())
        ->assertSessionHasErrors(['time' => 'Another appointment is already booked at that time.']);
    $this->actingAs($this->owner)->post(route('admin.appointments.store'), ownerBookingPayload(['time' => '07:00']))
        ->assertSessionHasErrors(['time' => 'Choose a time later than now.']);
    $this->actingAs($this->owner)->post(route('admin.appointments.store'), ownerBookingPayload(['time' => '10:30']))
        ->assertSessionHasErrors(['time' => 'Appointments start on the hour.']);

    expect(Appointment::count())->toBe(1);
});

test('appointments are only for existing clients', function () {
    foreach ([null, 999, $this->owner->id] as $userId) {
        $this->actingAs($this->owner)
            ->post(route('admin.appointments.store'), ownerBookingPayload(['user_id' => $userId]))
            ->assertSessionHasErrors('user_id');
    }

    expect(Appointment::count())->toBe(0)->and(User::count())->toBe(2);
});

test('the client can cancel an appointment the owner booked for them', function () {
    Mail::fake();
    $this->actingAs($this->owner)->post(route('admin.appointments.store'), ownerBookingPayload());
    $appointment = Appointment::sole();

    $this->actingAs($appointment->user)
        ->post(route('portal.appointments.cancel', $appointment))
        ->assertRedirect();

    expect($appointment->fresh()->status)->toBe(AppointmentStatus::Cancelled);
    Mail::assertQueued(AppointmentCancellation::class);
});

test('clients cannot book on behalf of others', function () {
    $this->actingAs($this->client)->get(route('admin.appointments.create'))->assertForbidden();
    $this->actingAs($this->client)->post(route('admin.appointments.store'), ownerBookingPayload())->assertForbidden();

    expect(Appointment::count())->toBe(0);
});
