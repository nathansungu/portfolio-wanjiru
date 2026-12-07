<?php

use App\Mail\TwoFactorCodeMail;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Fortify\Features;

/*
 * Users with an authenticator app stop at Fortify's challenge after their
 * password; "Other options → Email me a code" lets them finish with an
 * emailed code instead.
 */

beforeEach(function () {
    $this->skipUnlessFortifyHas(Features::twoFactorAuthentication());
    Cache::flush();
    Mail::fake();
    $this->user = User::factory()->withTwoFactor()->create(['email' => 'wanjiru@example.com']);
    RateLimiter::clear('two-factor-email-send.'.$this->user->id);
});

/** Logs in with the password, which parks the user on the app challenge. */
function startAppChallenge(User $user, bool $remember = false): void
{
    test()->post(route('login'), ['email' => $user->email, 'password' => 'password', 'remember' => $remember ? 'on' : null])
        ->assertRedirect(route('two-factor.login'));
    test()->assertGuest();
}

function emailedChallengeCode(): string
{
    $code = null;
    Mail::assertSent(TwoFactorCodeMail::class, function (TwoFactorCodeMail $m) use (&$code) {
        $code = $m->code;

        return true;
    });

    return $code;
}

test('the challenge page shows the masked address for the email option', function () {
    startAppChallenge($this->user);

    $this->get(route('two-factor.login'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('auth/two-factor-challenge')
            ->where('email', 'wa*****@example.com'));
});

test('a user with an authenticator app can sign in with an emailed code instead', function () {
    startAppChallenge($this->user);

    $this->post(route('two-factor.challenge-email.send'))->assertRedirect();
    Mail::assertSent(TwoFactorCodeMail::class, fn ($m) => $m->hasTo('wanjiru@example.com'));

    $this->post(route('two-factor.challenge-email.verify'), ['code' => emailedChallengeCode()])
        ->assertRedirect();

    $this->assertAuthenticatedAs($this->user);
    expect(session('login.id'))->toBeNull();

    // Signed in properly: the private area opens without another code.
    $this->get(route('portal.dashboard'))->assertOk();
});

test('"remember me" from the password step is honoured', function () {
    startAppChallenge($this->user, remember: true);

    $this->post(route('two-factor.challenge-email.send'));
    $this->post(route('two-factor.challenge-email.verify'), ['code' => emailedChallengeCode()]);

    $this->assertAuthenticatedAs($this->user);
    expect($this->user->fresh()->remember_token)->not->toBeNull();
});

test('a wrong code does not sign in, and the right one still works afterwards', function () {
    startAppChallenge($this->user);
    $this->post(route('two-factor.challenge-email.send'));
    $code = emailedChallengeCode();
    $wrong = $code === '000000' ? '111111' : '000000';

    $this->post(route('two-factor.challenge-email.verify'), ['code' => $wrong])->assertSessionHasErrors('code');
    $this->assertGuest();

    $this->post(route('two-factor.challenge-email.verify'), ['code' => $code]);
    $this->assertAuthenticatedAs($this->user);
});

test('the code must be six digits', function () {
    startAppChallenge($this->user);

    $this->post(route('two-factor.challenge-email.verify'), ['code' => 'abc'])->assertSessionHasErrors('code');
    $this->assertGuest();
});

test('an emailed code cannot be used without a pending login', function () {
    $this->post(route('two-factor.challenge-email.send'))->assertRedirect(route('login'));
    Mail::assertNothingSent();

    $this->post(route('two-factor.challenge-email.verify'), ['code' => '123456']);
    $this->assertGuest();
});

test('asking for codes is limited to three emails a minute', function () {
    startAppChallenge($this->user);

    foreach (range(1, 4) as $_) {
        $this->post(route('two-factor.challenge-email.send'));
    }

    Mail::assertSentCount(3);
});

test('the authenticator app and recovery codes still work as before', function () {
    startAppChallenge($this->user);

    $this->post(route('two-factor.login.store'), ['recovery_code' => 'recovery-code-1']);

    $this->assertAuthenticatedAs($this->user);
});
