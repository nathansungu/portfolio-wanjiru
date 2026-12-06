<?php

use App\Enums\UserRole;
use App\Mail\AccountInvite;
use App\Models\Appointment;
use App\Models\User;
use Illuminate\Support\Facades\Mail;

beforeEach(function () {
    $this->owner = User::factory()->owner()->create();
});

test('the owner sees clients (never the owner) with their activity', function () {
    $amina = User::factory()->create(['name' => 'Amina Otieno']);
    User::factory()->unverified()->create(['name' => 'Brian Kip']);
    Appointment::factory()->for($amina)->create();

    $this->actingAs($this->owner)->get(route('admin.users.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('admin/users/index')
            ->has('users', 2)
            ->where('users.0.name', 'Amina Otieno')
            ->where('users.0.appointmentsCount', 1)
            ->where('users.0.active', true)
            ->where('users.1.active', false));
});

test('users can be searched by name, email or a local phone number', function () {
    User::factory()->create(['name' => 'Amina Otieno', 'email' => 'amina@example.test', 'phone' => '0712345678']);
    User::factory()->create(['name' => 'Brian Kip', 'email' => 'brian@example.test']);

    foreach (['amina', 'AMINA@example', '0712 345', '254712'] as $term) {
        $this->actingAs($this->owner)->get(route('admin.users.index', ['q' => $term]))
            ->assertInertia(fn ($page) => $page
                ->has('users', 1)
                ->where('users.0.name', 'Amina Otieno')
                ->where('search', $term));
    }
});

test('the owner can add a client, who is emailed an invite (never a password)', function () {
    Mail::fake();

    $this->actingAs($this->owner)
        ->from(route('admin.orders.create'))
        ->post(route('admin.users.store'), ['name' => 'Jane Wambui', 'email' => 'Jane@Example.test', 'phone' => '0712 345 678'])
        ->assertRedirect(route('admin.orders.create'));

    $user = User::where('email', 'jane@example.test')->sole();

    expect($user->role)->toBe(UserRole::Client)
        ->and($user->phone)->toBe('254712345678')
        ->and($user->email_verified_at)->toBeNull();

    Mail::assertQueued(AccountInvite::class, fn ($m) => $m->user->is($user) && str_contains($m->setPasswordUrl, 'reset-password'));
});

test('adding a user validates email uniqueness and phone format', function () {
    User::factory()->create(['email' => 'taken@example.test']);

    $this->actingAs($this->owner)
        ->post(route('admin.users.store'), ['name' => 'X', 'email' => 'TAKEN@example.test'])
        ->assertSessionHasErrors(['email' => 'A user with this email already exists. Search for them instead.']);
    $this->actingAs($this->owner)
        ->post(route('admin.users.store'), ['name' => 'X', 'email' => 'new@example.test', 'phone' => '12345'])
        ->assertSessionHasErrors('phone');

    expect(User::count())->toBe(2);
});

test('clients and guests cannot see or add users', function () {
    $client = User::factory()->create();

    $this->get(route('admin.users.index'))->assertRedirect(route('login'));
    $this->actingAs($client)->get(route('admin.users.index'))->assertForbidden();
    $this->actingAs($client)
        ->post(route('admin.users.store'), ['name' => 'X', 'email' => 'x@example.test'])
        ->assertForbidden();

    expect(User::count())->toBe(2);
});
