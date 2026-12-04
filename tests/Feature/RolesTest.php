<?php

use App\Enums\UserRole;
use App\Models\User;
use Database\Seeders\OwnerSeeder;

test('new users default to the client role', function () {
    expect(User::factory()->create()->role)->toBe(UserRole::Client);
});

test('role cannot be mass assigned', function () {
    $user = User::create([
        'name' => 'X', 'email' => 'x@example.com', 'password' => 'password', 'role' => 'owner',
    ]);

    expect($user->fresh()->role)->toBe(UserRole::Client);
});

test('registration always creates a client', function () {
    $this->post(route('register.store'), [
        'name' => 'Eve', 'email' => 'eve@example.com',
        'password' => 'password-123-XYZ', 'password_confirmation' => 'password-123-XYZ',
        'role' => 'owner',
    ]);

    expect(User::where('email', 'eve@example.com')->first()->role)->toBe(UserRole::Client);
});

test('guests are redirected away from the portal and admin', function () {
    $this->get(route('portal.dashboard'))->assertRedirect(route('login'));
    $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
});

test('clients can open the portal but not admin', function () {
    $this->actingAs(User::factory()->create());

    $this->get(route('portal.dashboard'))->assertOk();
    $this->get(route('admin.dashboard'))->assertForbidden();
});

test('the owner can open admin', function () {
    $this->actingAs(User::factory()->owner()->create());

    $this->get(route('admin.dashboard'))->assertOk();
});

test('the owner seeder creates one verified owner and is idempotent', function () {
    config(['portfolio.owner' => ['name' => 'Wanjiru', 'email' => 'owner@example.com', 'password' => 'secret-pass-123']]);

    $this->seed(OwnerSeeder::class);
    $this->seed(OwnerSeeder::class);

    $owners = User::where('role', UserRole::Owner)->get();
    expect($owners)->toHaveCount(1)
        ->and($owners->first()->email_verified_at)->not->toBeNull();
});

test('the owner seeder skips when credentials are missing', function () {
    config(['portfolio.owner' => ['name' => 'W', 'email' => null, 'password' => null]]);

    $this->seed(OwnerSeeder::class);

    expect(User::count())->toBe(0);
});
