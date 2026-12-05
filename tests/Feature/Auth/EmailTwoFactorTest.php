<?php

use App\Mail\TwoFactorCodeMail;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;

beforeEach(function () {
    config(['auth.email_two_factor' => true]);
    Cache::flush();
    RateLimiter::clear('two-factor-email-send.1');
    Mail::fake();
    $this->user = User::factory()->create();
});

function currentCode(): string
{
    $code = null;
    Mail::assertSent(TwoFactorCodeMail::class, function ($m) use (&$code) {
        $code = $m->code;

        return true;
    });

    return $code;
}

test('signed-in users are sent to the code page before any private area', function () {
    $this->actingAs($this->user)->get(route('portal.dashboard'))->assertRedirect(route('two-factor.email.show'));
    $this->actingAs($this->user)->get(route('profile.edit'))->assertRedirect(route('two-factor.email.show'));
    $this->actingAs($this->user)->get(route('portal.cart.index'))->assertRedirect(route('two-factor.email.show'));
});

test('the owner is gated too', function () {
    $this->actingAs(User::factory()->owner()->create())->get(route('admin.dashboard'))->assertRedirect(route('two-factor.email.show'));
});

test('public pages stay open', function () {
    $this->actingAs($this->user)->get(route('about'))->assertOk();
});

test('guests still go to login', function () {
    $this->get(route('portal.dashboard'))->assertRedirect(route('login'));
    $this->get(route('two-factor.email.show'))->assertRedirect(route('login'));
});

test('opening the challenge emails a six digit code', function () {
    $this->actingAs($this->user)->get(route('two-factor.email.show'))->assertOk()->assertInertia(fn ($p) => $p->component('auth/email-two-factor'));

    Mail::assertSent(TwoFactorCodeMail::class, fn ($m) => $m->hasTo($this->user->email) && preg_match('/^\d{6}$/', $m->code));
});

test('the right code unlocks the session and returns to where you were going', function () {
    $this->actingAs($this->user)->get(route('portal.cart.index'));
    $this->get(route('two-factor.email.show'));
    $code = currentCode();

    $this->post(route('two-factor.email.verify'), ['code' => $code])->assertRedirect(route('portal.cart.index'));
    $this->get(route('portal.dashboard'))->assertOk();
});

test('a wrong code is rejected and the code is single use', function () {
    $this->actingAs($this->user)->get(route('two-factor.email.show'));
    $code = currentCode();
    $wrong = $code === '000000' ? '111111' : '000000';

    $this->post(route('two-factor.email.verify'), ['code' => $wrong])->assertSessionHasErrors('code');
    $this->get(route('portal.dashboard'))->assertRedirect(route('two-factor.email.show'));

    $this->post(route('two-factor.email.verify'), ['code' => $code])->assertRedirect();
    $this->flushSession();
    $this->actingAs($this->user)->post(route('two-factor.email.verify'), ['code' => $code])->assertSessionHasErrors('code');
});

test('five wrong guesses burn the code', function () {
    $this->actingAs($this->user)->get(route('two-factor.email.show'));
    $code = currentCode();
    $wrong = $code === '000000' ? '111111' : '000000';

    foreach (range(1, 5) as $_) {
        $this->post(route('two-factor.email.verify'), ['code' => $wrong]);
    }

    $this->post(route('two-factor.email.verify'), ['code' => $code])->assertSessionHasErrors('code');
});

test('codes are validated and never stored in plain text', function () {
    $this->actingAs($this->user)->get(route('two-factor.email.show'));
    $code = currentCode();

    $this->post(route('two-factor.email.verify'), ['code' => 'abc'])->assertSessionHasErrors('code');
    $this->post(route('two-factor.email.verify'), [])->assertSessionHasErrors('code');
    expect(json_encode(Cache::get('two-factor-email.'.$this->user->id)))->not->toContain($code);
});

test('resending is limited to three emails a minute', function () {
    $this->actingAs($this->user)->get(route('two-factor.email.show'));

    foreach (range(1, 4) as $_) {
        $this->post(route('two-factor.email.resend'))->assertRedirect();
    }

    Mail::assertSentCount(3);
});

test('a session verified for one user does not carry over to another', function () {
    $this->actingAs($this->user)->get(route('two-factor.email.show'));
    $this->post(route('two-factor.email.verify'), ['code' => currentCode()]);

    $this->actingAs(User::factory()->create())->get(route('portal.dashboard'))->assertRedirect(route('two-factor.email.show'));
});

test('users with an authenticator app are not asked twice', function () {
    $user = User::factory()->create(['two_factor_secret' => 'x', 'two_factor_confirmed_at' => now()]);

    $this->actingAs($user)->get(route('portal.dashboard'))->assertOk();
});

test('the feature can be switched off for testing', function () {
    config(['auth.email_two_factor' => false]);

    $this->actingAs($this->user)->get(route('portal.dashboard'))->assertOk();
});

test('clicking the verification link verifies the email and lands on the dashboard without a code prompt', function () {
    $user = User::factory()->unverified()->create();
    $url = URL::temporarySignedRoute('verification.verify', now()->addHour(), ['id' => $user->id, 'hash' => sha1($user->email)]);

    $this->actingAs($user)->get($url)->assertRedirect();

    expect($user->fresh()->hasVerifiedEmail())->toBeTrue();
    $this->get(route('portal.dashboard'))->assertOk();
    Mail::assertNothingSent();
});

test('verification does not skip the code for anyone else', function () {
    $user = User::factory()->unverified()->create();
    $other = User::factory()->create();
    $url = URL::temporarySignedRoute('verification.verify', now()->addHour(), ['id' => $user->id, 'hash' => sha1($user->email)]);

    $this->actingAs($other)->get($url)->assertForbidden();
    $this->get(route('portal.dashboard'))->assertRedirect(route('two-factor.email.show'));
});
