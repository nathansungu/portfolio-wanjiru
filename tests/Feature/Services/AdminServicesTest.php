<?php

use App\Enums\RequestStatus;
use App\Events\ServiceRequestStatusChanged;
use App\Models\Service;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Support\Facades\Event;

function servicePayload(array $o = []): array
{
    return array_merge([
        'name' => 'Payroll Setup', 'description' => 'We set up your payroll.', 'price_kes' => 8000,
        'turnaround' => '4 days', 'inclusions' => ['PAYE set-up', 'Payslip template'], 'is_published' => true,
    ], $o);
}

beforeEach(fn () => $this->owner = User::factory()->owner()->create());

test('the owner can create a service with a unique slug', function () {
    $this->actingAs($this->owner)->post(route('admin.services.store'), servicePayload())->assertRedirect(route('admin.services.index'));
    $this->actingAs($this->owner)->post(route('admin.services.store'), servicePayload())->assertRedirect();

    expect(Service::pluck('slug')->all())->toBe(['payroll-setup', 'payroll-setup-2'])
        ->and(Service::first()->inclusions)->toBe(['PAYE set-up', 'Payslip template']);
});

test('editing keeps the slug stable', function () {
    $service = Service::factory()->create(['slug' => 'keep-me']);

    $this->actingAs($this->owner)->put(route('admin.services.update', $service), servicePayload(['name' => 'Totally New Name']))->assertRedirect();

    expect($service->fresh())->slug->toBe('keep-me')->name->toBe('Totally New Name')->price_kes->toBe(8000);
});

test('service validation', function () {
    $this->actingAs($this->owner)->post(route('admin.services.store'), servicePayload(['name' => '', 'price_kes' => 0, 'inclusions' => []]))
        ->assertSessionHasErrors(['name', 'price_kes', 'inclusions']);
});

test('the owner can publish and unpublish', function () {
    $service = Service::factory()->create();

    $this->actingAs($this->owner)->patch(route('admin.services.publish', $service), ['published' => false])->assertRedirect();
    expect($service->fresh()->is_published)->toBeFalse();

    $this->actingAs($this->owner)->patch(route('admin.services.publish', $service), ['published' => true]);
    expect($service->fresh()->is_published)->toBeTrue();
});

test('the owner can change a request status and the client is notified', function () {
    Event::fake([ServiceRequestStatusChanged::class]);
    $request = ServiceRequest::factory()->create();

    $this->actingAs($this->owner)->patch(route('admin.requests.status', $request), ['status' => 'in_progress'])->assertRedirect();

    expect($request->fresh()->status)->toBe(RequestStatus::InProgress);
    Event::assertDispatched(ServiceRequestStatusChanged::class);
});

test('setting the same status does not re-notify, and invalid statuses are rejected', function () {
    Event::fake([ServiceRequestStatusChanged::class]);
    $request = ServiceRequest::factory()->create();

    $this->actingAs($this->owner)->patch(route('admin.requests.status', $request), ['status' => 'submitted']);
    Event::assertNotDispatched(ServiceRequestStatusChanged::class);

    $this->actingAs($this->owner)->patch(route('admin.requests.status', $request), ['status' => 'bogus'])->assertSessionHasErrors('status');
});

test('admin pages render for the owner', function () {
    $service = Service::factory()->create();
    ServiceRequest::factory()->create();

    $this->actingAs($this->owner)->get(route('admin.requests.index'))->assertOk()->assertInertia(fn ($p) => $p->has('requests', 1)->has('statuses', 4));
    $this->actingAs($this->owner)->get(route('admin.services.index'))->assertOk();
    $this->actingAs($this->owner)->get(route('admin.services.create'))->assertOk();
    $this->actingAs($this->owner)->get(route('admin.services.edit', $service))->assertOk();
    $this->actingAs($this->owner)->get(route('admin.dashboard'))->assertOk()->assertInertia(fn ($p) => $p->has('stats', 3));
});

test('clients and guests are locked out of every admin services route', function () {
    $service = Service::factory()->create();
    $request = ServiceRequest::factory()->create();
    $client = User::factory()->create();

    $calls = [
        fn ($t) => $t->get(route('admin.requests.index')),
        fn ($t) => $t->patch(route('admin.requests.status', $request), ['status' => 'completed']),
        fn ($t) => $t->get(route('admin.services.index')),
        fn ($t) => $t->get(route('admin.services.create')),
        fn ($t) => $t->post(route('admin.services.store'), servicePayload()),
        fn ($t) => $t->get(route('admin.services.edit', $service)),
        fn ($t) => $t->put(route('admin.services.update', $service), servicePayload()),
        fn ($t) => $t->patch(route('admin.services.publish', $service), ['published' => false]),
    ];

    foreach ($calls as $call) {
        $call($this)->assertRedirect(route('login'));
        $call($this->actingAs($client))->assertForbidden();
        auth()->logout();
    }

    expect($request->fresh()->status)->toBe(RequestStatus::Submitted)->and($service->fresh()->is_published)->toBeTrue();
});
