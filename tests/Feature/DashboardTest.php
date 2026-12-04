<?php

use App\Models\User;

test('guests are redirected to the login page', function () {
    $this->get(route('dashboard'))->assertRedirect(route('login'));
});

test('clients are sent to the portal', function () {
    $this->actingAs(User::factory()->create());

    $this->get(route('dashboard'))->assertRedirect(route('portal.dashboard'));
});

test('the owner is sent to the admin dashboard', function () {
    $this->actingAs(User::factory()->owner()->create());

    $this->get(route('dashboard'))->assertRedirect(route('admin.dashboard'));
});
