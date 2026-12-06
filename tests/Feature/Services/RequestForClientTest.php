<?php

use App\Enums\RequestStatus;
use App\Mail\ServiceRequestOpened;
use App\Mail\ServiceRequestReceived;
use App\Models\Service;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Support\Facades\Mail;

beforeEach(function () {
    $this->owner = User::factory()->owner()->create();
    $this->client = User::factory()->create(['name' => 'Peter Mwangi']);
    $this->service = Service::factory()->create(['name' => 'Tax Return', 'price_kes' => 6500]);
});

function requestForClientPayload(array $o = []): array
{
    return array_merge(['status' => 'submitted', 'notes' => 'Agreed on the phone'], $o);
}

test('the owner sees the new request form with hidden services and a preselected client', function () {
    Service::factory()->unpublished()->create(['name' => 'Private Audit']);

    $this->actingAs($this->owner)->get(route('admin.requests.create', ['client' => $this->client->id]))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('admin/requests/create')
            ->has('clients', 1)
            ->where('selectedClientId', $this->client->id)
            ->has('services', 2)
            ->has('statuses', 4));
});

test('the owner can open a request for a client, who is emailed', function () {
    Mail::fake();

    $this->actingAs($this->owner)
        ->post(route('admin.requests.store'), requestForClientPayload(['user_id' => $this->client->id, 'service_id' => $this->service->id]))
        ->assertRedirect(route('admin.requests.index'));

    expect(ServiceRequest::sole())
        ->user_id->toBe($this->client->id)
        ->recorded_by->toBe($this->owner->id)
        ->service_name->toBe('Tax Return')
        ->price_kes->toBe(6500)
        ->status->toBe(RequestStatus::Submitted);

    Mail::assertQueued(ServiceRequestOpened::class, fn ($m) => $m->hasTo($this->client->email));
    // She did it herself, so she is not notified.
    Mail::assertNotQueued(ServiceRequestReceived::class);
});

test('the starting status can be chosen and hidden services are allowed', function () {
    Mail::fake();
    $hidden = Service::factory()->unpublished()->create();

    $this->actingAs($this->owner)
        ->post(route('admin.requests.store'), requestForClientPayload([
            'user_id' => $this->client->id, 'service_id' => $hidden->id, 'status' => 'in_progress',
        ]))
        ->assertRedirect(route('admin.requests.index'));

    expect(ServiceRequest::sole())->service_id->toBe($hidden->id)->status->toBe(RequestStatus::InProgress);
});

test('requests are only for existing clients', function () {
    foreach ([null, 999, $this->owner->id] as $userId) {
        $this->actingAs($this->owner)
            ->post(route('admin.requests.store'), requestForClientPayload(['user_id' => $userId, 'service_id' => $this->service->id]))
            ->assertSessionHasErrors('user_id');
    }

    expect(ServiceRequest::count())->toBe(0)->and(User::count())->toBe(2);
});

test('the one-open-request rule still applies', function () {
    ServiceRequest::factory()->for($this->client)->create(['service_id' => $this->service->id, 'status' => RequestStatus::InReview]);

    $this->actingAs($this->owner)
        ->post(route('admin.requests.store'), requestForClientPayload(['user_id' => $this->client->id, 'service_id' => $this->service->id]))
        ->assertSessionHasErrors(['service_id' => 'This client already has an open request for this service.']);

    expect(ServiceRequest::count())->toBe(1);
});

test('clients cannot open requests for others', function () {
    $this->actingAs($this->client)->get(route('admin.requests.create'))->assertForbidden();
    $this->actingAs($this->client)
        ->post(route('admin.requests.store'), requestForClientPayload(['user_id' => $this->client->id, 'service_id' => $this->service->id]))
        ->assertForbidden();

    expect(ServiceRequest::count())->toBe(0);
});

test('a client submitting their own request still notifies the owner and gets no extra email', function () {
    Mail::fake();

    $this->actingAs($this->client)->post(route('portal.requests.store', $this->service), ['notes' => null]);

    Mail::assertQueued(ServiceRequestReceived::class);
    Mail::assertNotQueued(ServiceRequestOpened::class);
    expect(ServiceRequest::sole()->recorded_by)->toBeNull();
});
