<?php

use App\Models\User;
use Illuminate\Support\Facades\Password;

test('setting a password through the emailed link verifies the account', function () {
    $user = User::factory()->unverified()->create();
    $token = Password::broker()->createToken($user);

    $this->post(route('password.update'), [
        'token' => $token, 'email' => $user->email,
        'password' => 'a-Strong-pass-123', 'password_confirmation' => 'a-Strong-pass-123',
    ])->assertRedirect();

    expect($user->fresh()->email_verified_at)->not->toBeNull();
});
