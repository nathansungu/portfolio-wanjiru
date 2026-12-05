<?php

use App\Enums\RequestStatus;
use App\Events\ServiceRequestStatusChanged;
use App\Events\ServiceRequestSubmitted;
use App\Listeners\NotifyOwnerOfServiceRequest;
use App\Listeners\SendRequestStatusUpdate;
use App\Mail\ServiceRequestReceived;
use App\Mail\ServiceRequestStatusUpdated;
use App\Models\Service;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;

test('a client can request a service and the price is snapshotted', function () {
    Event::fake([ServiceRequestSubmitted::class]);
    $client = User::factory()->create();
    $service = Service::factory()->create(['price_kes' => 6500, 'name' => 'Tax Return']);

    $this->actingAs($client)
        ->post(route('portal.requests.store', $service), ['notes' => 'Two directors, VAT registered.'])
        ->assertRedirect(route('services.show', $service));

    $request = ServiceRequest::sole();
    expect($request->user_id)->toBe($client->id)
        ->and($request->status)->toBe(RequestStatus::Submitted)
        ->and($request->service_name)->toBe('Tax Return')
        ->and($request->price_kes)->toBe(6500)
        ->and($request->notes)->toBe('Two directors, VAT registered.');

    Event::assertDispatched(ServiceRequestSubmitted::class);

    // Editing the service later does not change the record.
    $service->update(['name' => 'Renamed', 'price_kes' => 9999]);
    expect($request->fresh()->service_name)->toBe('Tax Return')->and($request->fresh()->price_kes)->toBe(6500);
});

test('guests cannot request a service', function () {
    $service = Service::factory()->create();

    $this->post(route('portal.requests.store', $service), [])->assertRedirect(route('login'));

    expect(ServiceRequest::count())->toBe(0);
});

test('an unverified account cannot request a service', function () {
    $service = Service::factory()->create();

    $this->actingAs(User::factory()->unverified()->create())
        ->post(route('portal.requests.store', $service))->assertRedirect(route('verification.notice'));
});

test('an open request blocks a duplicate but a completed one does not', function () {
    $client = User::factory()->create();
    $service = Service::factory()->create();

    $this->actingAs($client)->post(route('portal.requests.store', $service))->assertRedirect();
    $this->actingAs($client)->post(route('portal.requests.store', $service))->assertSessionHasErrors('notes');
    expect(ServiceRequest::count())->toBe(1);

    ServiceRequest::sole()->update(['status' => RequestStatus::Completed]);

    $this->actingAs($client)->post(route('portal.requests.store', $service))->assertRedirect();
    expect(ServiceRequest::count())->toBe(2);
});

test('unpublished services cannot be requested', function () {
    $service = Service::factory()->unpublished()->create();

    $this->actingAs(User::factory()->create())
        ->post(route('portal.requests.store', $service))->assertSessionHasErrors('notes');

    expect(ServiceRequest::count())->toBe(0);
});

test('the service page shows the clients open request', function () {
    $client = User::factory()->create();
    $service = Service::factory()->create();
    ServiceRequest::factory()->for($client)->for($service)->create();

    $this->actingAs($client)->get(route('services.show', $service))
        ->assertInertia(fn ($p) => $p->where('openRequest.status', 'submitted'));

    $this->actingAs(User::factory()->create())->get(route('services.show', $service))
        ->assertInertia(fn ($p) => $p->where('openRequest', null));
});

test('a client sees only their own requests in the portal', function () {
    $me = User::factory()->create();
    $mine = ServiceRequest::factory()->for($me)->create();
    ServiceRequest::factory()->create();

    $this->actingAs($me)->get(route('portal.dashboard'))
        ->assertInertia(fn ($p) => $p->has('requests', 1)->where('requests.0.id', $mine->id));
});

test('the owner is emailed about a new request and the client about status changes', function () {
    Mail::fake();
    $owner = User::factory()->owner()->create();
    $request = ServiceRequest::factory()->create();

    (new NotifyOwnerOfServiceRequest)->handle(new ServiceRequestSubmitted($request));
    (new SendRequestStatusUpdate)->handle(new ServiceRequestStatusChanged($request));

    Mail::assertQueued(ServiceRequestReceived::class, fn ($m) => $m->hasTo($owner->email));
    Mail::assertQueued(ServiceRequestStatusUpdated::class, fn ($m) => $m->hasTo($request->user->email));
});
