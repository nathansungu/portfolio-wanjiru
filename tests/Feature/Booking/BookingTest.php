<?php

use App\Enums\AppointmentStatus;
use App\Enums\UserRole;
use App\Events\AppointmentBooked;
use App\Listeners\NotifyOwnerOfAppointment;
use App\Listeners\SendAppointmentConfirmation;
use App\Mail\AppointmentBookedOwner;
use App\Mail\AppointmentConfirmed;
use App\Models\Appointment;
use App\Models\AvailabilityRule;
use App\Models\BlockedDate;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;

/** Next Monday that is inside the booking window. */
function bookableMonday(): CarbonImmutable
{
    return CarbonImmutable::today()->next('Monday');
}

function bookingPayload(array $overrides = []): array
{
    $monday = bookableMonday();

    return array_merge([
        'type' => 'tax-review',
        'mode' => 'video',
        'date' => $monday->format('Y-m-d'),
        'time' => '10:00',
        'name' => 'Amina Otieno',
        'email' => 'amina@example.com',
        'phone' => '+254700111222',
        'notes' => 'VAT question',
        'wants_reminders' => true,
    ], $overrides);
}

test('the booking page renders with days and slots', function () {
    $date = bookableMonday()->format('Y-m-d');

    $this->get(route('book', ['date' => $date]))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('public/book')
            ->has('days', 90) // default window (config booking.horizon_days)
            ->where('selectedDate', $date)
            ->has('slots', 7)); // 09-16 minus 13:00 lunch
});

test('a guest booking creates a verified-later client account and one appointment', function () {
    Event::fake([AppointmentBooked::class]);

    $response = $this->post(route('book.store'), bookingPayload());

    $appointment = Appointment::sole();
    $response->assertRedirect();
    expect($response->headers->get('Location'))->toContain("book/confirmed/{$appointment->id}")->toContain('signature=');

    $user = User::where('email', 'amina@example.com')->sole();
    expect($user->role)->toBe(UserRole::Client)
        ->and($user->email_verified_at)->toBeNull()
        ->and($appointment->user_id)->toBe($user->id)
        ->and($appointment->status)->toBe(AppointmentStatus::Confirmed)
        ->and($appointment->duration_minutes)->toBe(60);

    Event::assertDispatched(AppointmentBooked::class, fn ($e) => $e->accountCreated === true);
    $this->assertGuest();
});

test('booking with an existing email attaches to that account and does not log the guest in', function () {
    $existing = User::factory()->create(['email' => 'amina@example.com']);

    $this->post(route('book.store'), bookingPayload())->assertRedirect();

    expect(User::count())->toBe(1)
        ->and(Appointment::sole()->user_id)->toBe($existing->id);
    $this->assertGuest();
});

test('email matching is case-insensitive', function () {
    User::factory()->create(['email' => 'amina@example.com']);

    $this->post(route('book.store'), bookingPayload(['email' => 'Amina@Example.com']))->assertRedirect();

    expect(User::count())->toBe(1);
});

test('a logged-in client books under their own account email', function () {
    $client = User::factory()->create();

    $this->actingAs($client)
        ->post(route('book.store'), bookingPayload(['email' => 'someone-else@example.com']))
        ->assertRedirect();

    $appointment = Appointment::sole();
    expect($appointment->user_id)->toBe($client->id)
        ->and($appointment->email)->toBe($client->email)
        ->and(User::count())->toBe(1);
});

test('confirmation and owner emails are queued by the listeners', function () {
    Mail::fake();
    $owner = User::factory()->owner()->create();

    $this->post(route('book.store'), bookingPayload())->assertRedirect();
    // Listeners are queued; run them against the sync queue for this assertion.
    $event = new AppointmentBooked(Appointment::sole(), true);
    (new SendAppointmentConfirmation)->handle($event);
    (new NotifyOwnerOfAppointment)->handle($event);

    Mail::assertQueued(AppointmentConfirmed::class, fn ($m) => $m->hasTo('amina@example.com') && $m->setPasswordUrl !== null);
    Mail::assertQueued(AppointmentBookedOwner::class, fn ($m) => $m->hasTo($owner->email));
});

test('an existing account does not get a set-password link', function () {
    Mail::fake();
    User::factory()->create(['email' => 'amina@example.com']);

    $this->post(route('book.store'), bookingPayload());
    (new SendAppointmentConfirmation)->handle(new AppointmentBooked(Appointment::sole(), false));

    Mail::assertQueued(AppointmentConfirmed::class, fn ($m) => $m->setPasswordUrl === null);
});

test('the same slot cannot be booked twice', function () {
    $this->post(route('book.store'), bookingPayload())->assertRedirect();

    $this->post(route('book.store'), bookingPayload(['email' => 'other@example.com']))
        ->assertSessionHasErrors('time');

    expect(Appointment::count())->toBe(1)
        ->and(User::where('email', 'other@example.com')->exists())->toBeFalse();
});

test('a cancelled slot can be booked again', function () {
    $this->post(route('book.store'), bookingPayload());
    $first = Appointment::sole();
    $first->update(['status' => AppointmentStatus::Cancelled, 'active_slot' => null]);

    $this->post(route('book.store'), bookingPayload(['email' => 'other@example.com']))->assertRedirect();

    expect(Appointment::count())->toBe(2);
});

test('the database rejects a double booking even if the checks are bypassed', function () {
    Appointment::factory()->create();

    expect(fn () => Appointment::factory()->create())->toThrow(UniqueConstraintViolationException::class);
});

test('unavailable times are rejected', function (array $override) {
    $this->post(route('book.store'), bookingPayload($override))->assertSessionHasErrors('time');

    expect(Appointment::count())->toBe(0);
})->with([
    'lunch hour' => [['time' => '13:00']],
    'before opening' => [['time' => '08:00']],
    'at closing time' => [['time' => '17:00']],
    'not on the hour' => [['time' => '10:30']],
    'weekend' => [['date' => CarbonImmutable::today()->next('Saturday')->format('Y-m-d')]],
    'today' => [['date' => today()->format('Y-m-d')]],
    'in the past' => [['date' => today()->subDay()->format('Y-m-d')]],
    'beyond the window' => [['date' => today()->addDays(91)->format('Y-m-d')]],
]);

test('blocked dates and disabled days are rejected', function () {
    BlockedDate::create(['date' => bookableMonday()->format('Y-m-d')]);

    $this->post(route('book.store'), bookingPayload())->assertSessionHasErrors('time');
});

test('availability rules change which hours are offered', function () {
    AvailabilityRule::where('day_of_week', 1)->update(['start_hour' => 14, 'end_hour' => 16]);

    $this->post(route('book.store'), bookingPayload(['time' => '10:00']))->assertSessionHasErrors('time');
    $this->post(route('book.store'), bookingPayload(['time' => '14:00']))->assertRedirect();
});

test('validation requires the essentials', function () {
    $this->post(route('book.store'), [])->assertSessionHasErrors(['type', 'mode', 'date', 'time', 'name', 'email']);
});

test('the confirmation page needs a valid signature', function () {
    $appointment = Appointment::factory()->create();

    $this->get(route('book.confirmation', $appointment))->assertForbidden();
    $this->get(URL::signedRoute('book.confirmation', $appointment))->assertOk();
});
