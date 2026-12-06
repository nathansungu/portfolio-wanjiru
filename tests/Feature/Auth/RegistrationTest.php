<?php

use Laravel\Fortify\Features;

beforeEach(function () {
    $this->skipUnlessFortifyHas(Features::registration());
});

test('registration screen can be rendered', function () {
    $response = $this->get(route('register'));

    $response->assertOk();
});

test('new users can register', function () {
    $response = $this->post(route('register.store'), [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect(route('dashboard', absolute: false));
});

test('passwords need at least 6 characters and nothing more', function () {
    $this->post(route('register.store'), [
        'name' => 'Short', 'email' => 'short@example.com', 'password' => 'abc12', 'password_confirmation' => 'abc12',
    ])->assertSessionHasErrors('password');
    $this->assertGuest();

    $this->post(route('register.store'), [
        'name' => 'Six', 'email' => 'six@example.com', 'password' => 'kahawa', 'password_confirmation' => 'kahawa',
    ])->assertSessionHasNoErrors();
    $this->assertAuthenticated();
});
