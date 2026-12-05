<?php

use App\Actions\Booking\SendAppointmentReminders;
use App\Mail\AppointmentReminder;
use App\Models\Appointment;
use App\Models\User;
use Illuminate\Support\Facades\Mail;

beforeEach(function () {
    Mail::fake();
    $this->owner = User::factory()->owner()->create();
});

function appointmentAt($start, array $attrs = []): Appointment
{
    return Appointment::factory()->create(array_merge([
        'starts_at' => $start, 'active_slot' => $start, 'created_at' => now()->subDays(5),
    ], $attrs));
}

test('the 24 hour reminder goes to client and owner once', function () {
    appointmentAt(now()->addHours(20));

    expect(app(SendAppointmentReminders::class)->handle())->toBe(1);
    Mail::assertQueuedCount(2);

    // Idempotent
    expect(app(SendAppointmentReminders::class)->handle())->toBe(0);
    Mail::assertQueuedCount(2);
});

test('the 1 hour reminder is sent inside the final hour', function () {
    $a = appointmentAt(now()->addMinutes(45), ['reminder_24h_sent_at' => now()->subHours(23)]);

    app(SendAppointmentReminders::class)->handle();

    Mail::assertQueued(AppointmentReminder::class, fn ($m) => $m->hours === 1 && ! $m->forOwner && $m->hasTo($a->email));
    Mail::assertQueued(AppointmentReminder::class, fn ($m) => $m->hours === 1 && $m->forOwner && $m->hasTo($this->owner->email));
});

test('clients who opted out only get the owner copy', function () {
    appointmentAt(now()->addHours(20), ['wants_reminders' => false]);

    app(SendAppointmentReminders::class)->handle();

    Mail::assertQueuedCount(1);
    Mail::assertQueued(AppointmentReminder::class, fn ($m) => $m->forOwner);
});

test('no reminders for cancelled, past or far-future appointments', function () {
    appointmentAt(now()->addHours(20))->update(['status' => 'cancelled']);
    appointmentAt(now()->subHour(), ['starts_at' => now()->subHour(), 'active_slot' => now()->subHour()]);
    appointmentAt(now()->addDays(3));

    expect(app(SendAppointmentReminders::class)->handle())->toBe(0);
});

test('a booking made inside 24 hours skips the 24 hour reminder', function () {
    appointmentAt(now()->addHours(20), ['created_at' => now()->subHour()]);

    expect(app(SendAppointmentReminders::class)->handle())->toBe(0);
});
