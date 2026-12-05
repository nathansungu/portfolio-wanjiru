<?php

use App\Actions\Booking\CancelAppointment;
use App\Events\AppointmentCancelled;
use App\Listeners\NotifyOwnerOfCancellation;
use App\Listeners\SendAppointmentCancellation;
use App\Mail\AppointmentCancellation;
use App\Mail\AppointmentCancelledOwner;
use App\Models\Appointment;
use App\Models\User;
use App\Support\IcsCalendar;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;

test('the client is emailed when the owner cancels, and the owner is not', function () {
    Mail::fake();
    $owner = User::factory()->owner()->create();
    $a = Appointment::factory()->for(User::factory())->create(['email' => 'client@example.com']);

    $this->actingAs($owner)->post(route('admin.appointments.cancel', $a))->assertRedirect();

    Mail::assertQueued(AppointmentCancellation::class, fn ($m) => $m->hasTo('client@example.com')
        && $m->byOwner && $m->appointment->is($a));
    Mail::assertQueuedCount(1);
});

test('when a client cancels, they get a confirmation and the owner is notified', function () {
    Mail::fake();
    $owner = User::factory()->owner()->create(['email' => 'owner@example.com']);
    $me = User::factory()->create();
    $a = Appointment::factory()->for($me)->create(['email' => $me->email]);

    $this->actingAs($me)->post(route('portal.appointments.cancel', $a))->assertRedirect();

    Mail::assertQueued(AppointmentCancellation::class, fn ($m) => $m->hasTo($me->email) && ! $m->byOwner);
    Mail::assertQueued(AppointmentCancelledOwner::class, fn ($m) => $m->hasTo($owner->email)
        && $m->hasReplyTo($me->email) && $m->appointment->is($a));
    Mail::assertQueuedCount(2);
});

test('the owner notification renders the client and the freed slot', function () {
    $a = Appointment::factory()->create(['name' => 'Amina', 'email' => 'amina@example.com']);

    expect((new AppointmentCancelledOwner($a))->render())
        ->toContain('Amina')->toContain('amina@example.com')->toContain('slot is free again')
        ->toContain(route('admin.appointments.index'));
});

test('cancelling twice sends one email', function () {
    Event::fake([AppointmentCancelled::class]);
    $owner = User::factory()->owner()->create();
    $a = Appointment::factory()->create();
    $action = app(CancelAppointment::class);

    expect($action->handle($a, $owner))->toBeTrue()
        ->and($action->handle($a->fresh(), $owner))->toBeFalse();

    Event::assertDispatchedTimes(AppointmentCancelled::class, 1);
    Event::assertListening(AppointmentCancelled::class, SendAppointmentCancellation::class);
    Event::assertListening(AppointmentCancelled::class, NotifyOwnerOfCancellation::class);
});

test('no email when cancelling is refused', function () {
    Mail::fake();
    $client = User::factory()->create();
    $a = Appointment::factory()->create();

    $this->actingAs($client)->post(route('admin.appointments.cancel', $a))->assertForbidden();
    $this->actingAs($client)->post(route('portal.appointments.cancel', $a))->assertForbidden();

    Mail::assertNothingQueued();
});

test('the cancellation email renders with the right wording and a calendar cancel', function () {
    $a = Appointment::factory()->create(['name' => 'Amina']);

    $byOwner = (new AppointmentCancellation($a, true))->render();
    $byClient = (new AppointmentCancellation($a, false))->render();

    expect($byOwner)->toContain('Amina')->toContain('had to cancel')->toContain(route('book'))
        ->and($byClient)->toContain('As requested');

    $ics = IcsCalendar::forAppointment($a, cancelled: true);
    expect($ics)->toContain('METHOD:CANCEL')->toContain('STATUS:CANCELLED')->toContain('UID:appointment-'.$a->id.'@')
        ->not->toContain('VALARM')
        ->and(IcsCalendar::forAppointment($a))->toContain('METHOD:PUBLISH')->toContain('SEQUENCE:0');
});
