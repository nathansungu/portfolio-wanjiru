<?php

use App\Mail\ContactMessageReceived;
use App\Models\ContactMessage;
use App\Models\Service;
use App\Models\User;
use Illuminate\Support\Facades\Mail;

test('public pages render for guests', function (string $route) {
    $this->get(route($route))->assertOk();
})->with(['home', 'about', 'expertise.index', 'contact', 'privacy']);

test('each expertise area renders and unknown ones 404', function () {
    foreach (array_keys(config('expertise')) as $slug) {
        $this->get(route('expertise.show', $slug))->assertOk();
    }

    $this->get(route('expertise.show', 'nonsense'))->assertNotFound();
});

test('contact form stores the message and notifies the owner', function () {
    Mail::fake();
    $owner = User::factory()->owner()->create();

    $this->post(route('contact.store'), [
        'name' => 'Amina', 'email' => 'amina@example.com', 'message' => 'Hello, I need help with VAT.',
    ])->assertRedirect();

    expect(ContactMessage::count())->toBe(1);
    Mail::assertQueued(ContactMessageReceived::class, fn ($m) => $m->hasTo($owner->email));
});

test('contact form validates input', function () {
    $this->post(route('contact.store'), ['name' => '', 'email' => 'nope', 'message' => 'short'])
        ->assertSessionHasErrors(['name', 'email', 'message']);

    expect(ContactMessage::count())->toBe(0);
});

test('contact form is rate limited', function () {
    $payload = ['name' => 'A', 'email' => 'a@example.com', 'message' => 'A long enough message.'];

    foreach (range(1, 5) as $i) {
        $this->post(route('contact.store'), $payload)->assertRedirect();
    }

    $this->post(route('contact.store'), $payload)->assertStatus(429);
});

test('an expertise page lists its related published services in config order, plus the other areas', function () {
    $health = Service::factory()->create(['slug' => 'tax-health']);
    $return = Service::factory()->create(['slug' => 'tax-return']);
    Service::factory()->create(['slug' => 'bookkeeping']);
    config(['expertise.tax.services' => ['tax-return', 'tax-health', 'missing']]);

    $this->get(route('expertise.show', 'tax'))->assertInertia(fn ($p) => $p
        ->component('public/expertise/show')
        ->has('services', 2)
        ->where('services.0.id', $return->id)
        ->where('services.1.id', $health->id)
        ->where('services.0.priceKes', null)
        ->has('others', count(config('expertise')) - 1)
        ->where('others', fn ($others) => collect($others)->pluck('slug')->doesntContain('tax'))
        ->has('banner'));

    $health->update(['is_published' => false]);
    $this->get(route('expertise.show', 'tax'))->assertInertia(fn ($p) => $p->has('services', 1));
});

test('the expertise index carries the how-it-works steps and banner', function () {
    $this->get(route('expertise.index'))->assertInertia(fn ($p) => $p
        ->has('expertise', count(config('expertise')))
        ->where('steps', config('about.steps'))
        ->where('banner.url', null));
});
