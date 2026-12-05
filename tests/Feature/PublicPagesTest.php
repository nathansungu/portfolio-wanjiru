<?php

use App\Mail\ContactMessageReceived;
use App\Models\ContactMessage;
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
