<?php

use App\Mail\ServiceRequestOpened;
use App\Models\Service;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Services\ServicePricing;

beforeEach(function () {
    $this->owner = User::factory()->owner()->create();
    $this->service = Service::factory()->create(['price_kes' => 6500]);
});

test('service prices are hidden from visitors by default', function () {
    expect(app(ServicePricing::class)->isPublic())->toBeFalse();

    $this->get(route('services.index'))->assertInertia(fn ($p) => $p->where('services.0.priceKes', null));
    $this->get(route('home'))->assertInertia(fn ($p) => $p->where('services.0.priceKes', null));

    $html = $this->get(route('services.show', $this->service))
        ->assertInertia(fn ($p) => $p->where('service.priceKes', null))
        ->getContent();
    // Neither the page data nor the search-engine JSON-LD carries the price.
    expect($html)->not->toContain('6500');
});

test('clients do not see prices on their requests while hidden', function () {
    $client = User::factory()->create();
    ServiceRequest::factory()->for($client)->for($this->service)->create(['price_kes' => 6500]);

    $this->actingAs($client)->get(route('portal.requests.index'))
        ->assertInertia(fn ($p) => $p->where('requests.0.priceKes', null));
    $this->actingAs($client)->get(route('portal.dashboard'))
        ->assertInertia(fn ($p) => $p->where('requests.0.priceKes', null));
});

test('the owner always sees prices', function () {
    ServiceRequest::factory()->for(User::factory()->create())->for($this->service)->create(['price_kes' => 6500]);

    $this->actingAs($this->owner)->get(route('admin.services.index'))
        ->assertInertia(fn ($p) => $p->where('services.0.priceKes', 6500)->where('pricesPublic', false));
    $this->actingAs($this->owner)->get(route('admin.requests.index'))
        ->assertInertia(fn ($p) => $p->where('requests.0.priceKes', 6500));
});

test('the owner can show prices on the site and hide them again', function () {
    $this->actingAs($this->owner)->put(route('admin.services.prices-visibility'), ['public' => true])->assertRedirect();
    expect(app(ServicePricing::class)->isPublic())->toBeTrue();

    auth()->logout();
    $this->get(route('services.index'))->assertInertia(fn ($p) => $p->where('services.0.priceKes', 6500));
    expect($this->get(route('services.show', $this->service))->getContent())->toContain('"price":6500');

    $this->actingAs($this->owner)->put(route('admin.services.prices-visibility'), ['public' => false]);
    auth()->logout();
    $this->get(route('services.index'))->assertInertia(fn ($p) => $p->where('services.0.priceKes', null));
});

test('the request-opened email only shows the price while prices are public', function () {
    $request = ServiceRequest::factory()->for(User::factory()->create())->for($this->service)->create(['price_kes' => 6500]);

    expect((new ServiceRequestOpened($request))->render())->not->toContain('6,500');

    app(ServicePricing::class)->setPublic(true);
    expect((new ServiceRequestOpened($request))->render())->toContain('KES 6,500');
});

test('only the owner can change price visibility', function () {
    $this->put(route('admin.services.prices-visibility'), ['public' => true])->assertRedirect(route('login'));
    $this->actingAs(User::factory()->create())->put(route('admin.services.prices-visibility'), ['public' => true])->assertForbidden();
    $this->actingAs($this->owner)->put(route('admin.services.prices-visibility'), [])->assertSessionHasErrors('public');

    expect(app(ServicePricing::class)->isPublic())->toBeFalse();
});
