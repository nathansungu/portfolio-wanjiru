<?php

use App\Models\Service;
use App\Models\User;
use Database\Seeders\ServiceSeeder;

test('the services page lists only published services in order', function () {
    Service::factory()->create(['name' => 'Second', 'slug' => 'second', 'sort_order' => 2]);
    Service::factory()->create(['name' => 'First', 'slug' => 'first', 'sort_order' => 1]);
    Service::factory()->unpublished()->create(['name' => 'Hidden', 'slug' => 'hidden']);

    $this->get(route('services.index'))->assertOk()->assertInertia(fn ($p) => $p
        ->component('public/services/index')
        ->has('services', 2)
        ->where('services.0.name', 'First')
        ->where('services.1.name', 'Second'));
});

test('a service page renders for guests', function () {
    $service = Service::factory()->create();

    $this->get(route('services.show', $service))->assertOk()->assertInertia(fn ($p) => $p
        ->where('service.slug', $service->slug)->where('openRequest', null));
});

test('unpublished and unknown services 404', function () {
    $service = Service::factory()->unpublished()->create();

    $this->get(route('services.show', $service))->assertNotFound();
    $this->get('/services/nonsense')->assertNotFound();
});

test('the log in to request link sends guests to login and then back to the service', function () {
    $service = Service::factory()->create();

    $this->get(route('services.request', $service))->assertRedirect(route('login'));

    $this->actingAs(User::factory()->create())
        ->get(route('services.request', $service))->assertRedirect(route('services.show', $service));
});

test('the service seeder is idempotent', function () {
    $this->seed(ServiceSeeder::class);
    $this->seed(ServiceSeeder::class);

    expect(Service::count())->toBe(5)->and(Service::where('slug', 'tax-return')->value('price_kes'))->toBe(6500);
});

test('the home page does not break without services', function () {
    $this->get(route('home'))->assertOk();
});
