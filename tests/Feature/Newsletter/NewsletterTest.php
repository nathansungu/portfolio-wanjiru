<?php

use App\Enums\CampaignStatus;
use App\Mail\CampaignMail;
use App\Mail\ConfirmSubscriptionMail;
use App\Models\Campaign;
use App\Models\Subscriber;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;

test('subscribing creates a pending subscriber and emails a confirmation link', function () {
    Mail::fake();

    $this->post(route('newsletter.subscribe'), ['email' => '  Jane@Example.COM '])->assertRedirect()->assertSessionHasNoErrors();

    $s = Subscriber::sole();
    expect($s->email)->toBe('jane@example.com')->and($s->token)->toHaveLength(40)->and($s->isActive())->toBeFalse()->and($s->status())->toBe('pending');
    Mail::assertQueued(ConfirmSubscriptionMail::class, fn ($m) => $m->hasTo('jane@example.com'));
});

test('the confirmation email carries a signed link, not a code', function () {
    $s = Subscriber::factory()->pending()->create();
    $mail = new ConfirmSubscriptionMail($s);

    expect($mail->confirmUrl())->toContain('newsletter/confirm/'.$s->token)->toContain('signature=');
    $mail->assertSeeInHtml('newsletter/confirm/'.$s->token, false);
});

test('clicking the signed link activates the subscription', function () {
    $s = Subscriber::factory()->pending()->create();
    $url = (new ConfirmSubscriptionMail($s))->confirmUrl();

    $this->get($url)->assertOk()->assertInertia(fn ($p) => $p->component('public/newsletter-confirmed'));

    expect($s->fresh())->isActive()->toBeTrue()->status()->toBe('subscribed');
});

test('unsigned, tampered, expired or unknown links do nothing', function () {
    $s = Subscriber::factory()->pending()->create();

    $this->get(route('newsletter.confirm', $s->token))->assertForbidden();
    $this->get((new ConfirmSubscriptionMail($s))->confirmUrl().'x')->assertForbidden();

    $expired = URL::temporarySignedRoute('newsletter.confirm', now()->subMinute(), ['token' => $s->token]);
    $this->get($expired)->assertForbidden();

    $this->get(URL::temporarySignedRoute('newsletter.confirm', now()->addDay(), ['token' => 'nope']))->assertNotFound();
    expect($s->fresh()->isActive())->toBeFalse();
});

test('pending subscribers never receive campaigns', function () {
    Mail::fake();
    $owner = User::factory()->owner()->create();
    Subscriber::factory()->count(2)->create();
    Subscriber::factory()->pending()->count(3)->create();

    $this->actingAs($owner)->post(route('admin.promotions.send', Campaign::factory()->create()))->assertRedirect();

    Mail::assertQueuedCount(2);
});

test('re-subscribing a pending address does not mail bomb it', function () {
    Mail::fake();
    Cache::flush();

    $this->post(route('newsletter.subscribe'), ['email' => 'a@example.com']);
    $this->post(route('newsletter.subscribe'), ['email' => 'a@example.com']);

    Mail::assertQueuedCount(1);
    expect(Subscriber::count())->toBe(1);
});

test('confirmed subscribers get nothing and nothing changes', function () {
    Mail::fake();
    $existing = Subscriber::factory()->create(['email' => 'a@example.com']);

    $this->post(route('newsletter.subscribe'), ['email' => 'a@example.com'])->assertSessionHasNoErrors();

    Mail::assertNothingQueued();
    expect($existing->fresh()->isActive())->toBeTrue()->and($existing->fresh()->token)->toBe($existing->token);
});

test('an unsubscribed address must confirm again', function () {
    Mail::fake();
    Cache::flush();
    $s = Subscriber::factory()->unsubscribed()->create(['email' => 'a@example.com']);

    $this->post(route('newsletter.subscribe'), ['email' => 'a@example.com']);

    expect($s->fresh())->status()->toBe('pending');
    Mail::assertQueued(ConfirmSubscriptionMail::class);
});

test('invalid emails are rejected', function () {
    $this->post(route('newsletter.subscribe'), ['email' => 'nope'])->assertSessionHasErrors('email');
    $this->post(route('newsletter.subscribe'), [])->assertSessionHasErrors('email');
    expect(Subscriber::count())->toBe(0);
});

test('unsubscribing needs a confirming POST, a GET never changes anything', function () {
    $s = Subscriber::factory()->create();

    $this->get(route('newsletter.unsubscribe', $s->token))->assertOk()->assertInertia(fn ($p) => $p->where('done', false));
    expect($s->fresh()->isActive())->toBeTrue();

    $this->post(route('newsletter.unsubscribe.store', $s->token))->assertOk()->assertInertia(fn ($p) => $p->where('done', true));
    expect($s->fresh()->isActive())->toBeFalse();
});

test('unknown unsubscribe tokens 404', function () {
    $this->get(route('newsletter.unsubscribe', 'nope'))->assertNotFound();
    $this->post(route('newsletter.unsubscribe.store', 'nope'))->assertNotFound();
});

test('the seeded home footer subscribe route is public', function () {
    $this->get(route('home'))->assertOk();
});

test('owner can save, edit a draft and the body is sanitized', function () {
    $owner = User::factory()->owner()->create();
    $payload = ['subject' => 'Deadline', 'body' => '<p>Hi</p><script>alert(1)</script><a href="javascript:x">x</a>'];

    $this->actingAs($owner)->post(route('admin.promotions.store'), $payload)->assertRedirect(route('admin.promotions.index'));

    $c = Campaign::sole();
    expect($c->body)->not->toContain('script')->not->toContain('javascript:')->and($c->status)->toBe(CampaignStatus::Draft);

    $this->actingAs($owner)->put(route('admin.promotions.update', $c), ['subject' => 'New', 'body' => '<p>Changed</p>'])->assertRedirect();
    expect($c->fresh()->subject)->toBe('New');
});

test('campaign validation', function () {
    $owner = User::factory()->owner()->create();

    $this->actingAs($owner)->post(route('admin.promotions.store'), ['subject' => '', 'body' => '<p> </p>'])->assertSessionHasErrors(['subject', 'body']);
});

test('sending queues one mail per active subscriber, only once', function () {
    Mail::fake();
    $owner = User::factory()->owner()->create();
    Subscriber::factory()->count(3)->create();
    Subscriber::factory()->unsubscribed()->create();
    $c = Campaign::factory()->create();

    $this->actingAs($owner)->post(route('admin.promotions.send', $c))->assertRedirect();
    $this->actingAs($owner)->post(route('admin.promotions.send', $c))->assertRedirect();

    Mail::assertQueuedCount(3);
    expect($c->fresh())->status->toBe(CampaignStatus::Sent)->recipient_count->toBe(3)->sent_at->not->toBeNull();
});

test('the campaign mail renders its body, an unsubscribe link and the header', function () {
    $s = Subscriber::factory()->create();
    $mail = new CampaignMail(Campaign::factory()->create(['body' => '<p>Hello list</p>']), $s);

    $mail->assertSeeInHtml('Hello list')->assertSeeInHtml(route('newsletter.unsubscribe', $s->token), false);
    expect($mail->headers()->text['List-Unsubscribe'])->toContain($s->token);
});

test('sent campaigns cannot be edited or sent again', function () {
    $owner = User::factory()->owner()->create();
    $c = Campaign::factory()->sent()->create();

    $this->actingAs($owner)->get(route('admin.promotions.edit', $c))->assertNotFound();
    $this->actingAs($owner)->put(route('admin.promotions.update', $c), ['subject' => 'x', 'body' => '<p>x</p>'])->assertStatus(422);
});

test('the promotions page never exposes subscriber tokens', function () {
    $owner = User::factory()->owner()->create();
    $s = Subscriber::factory()->create();

    $response = $this->actingAs($owner)->get(route('admin.promotions.index', ['tab' => 'subscribers']))->assertOk();

    expect($response->getContent())->not->toContain($s->token);
    $response->assertInertia(fn ($p) => $p->has('subscribers', 1)->where('activeCount', 1));
});

test('the promotions page shows one list at a time', function () {
    $owner = User::factory()->owner()->create();
    Subscriber::factory()->create();
    Campaign::factory()->create();

    $this->actingAs($owner)->get(route('admin.promotions.index'))->assertInertia(fn ($p) => $p
        ->where('tab', 'campaigns')->has('campaigns', 1)->has('subscribers', 0)->where('campaignCount', 1));
    $this->actingAs($owner)->get(route('admin.promotions.index', ['tab' => 'subscribers']))->assertInertia(fn ($p) => $p
        ->where('tab', 'subscribers')->has('campaigns', 0)->has('subscribers', 1));
    $this->actingAs($owner)->get(route('admin.promotions.index', ['tab' => 'nonsense']))->assertInertia(fn ($p) => $p->where('tab', 'campaigns'));
});

test('clients and guests are locked out of promotions', function () {
    $c = Campaign::factory()->create();
    $client = User::factory()->create();

    $calls = [
        fn ($t) => $t->get(route('admin.promotions.index')),
        fn ($t) => $t->get(route('admin.promotions.create')),
        fn ($t) => $t->post(route('admin.promotions.store'), ['subject' => 's', 'body' => '<p>b</p>']),
        fn ($t) => $t->get(route('admin.promotions.edit', $c)),
        fn ($t) => $t->put(route('admin.promotions.update', $c), ['subject' => 's', 'body' => '<p>b</p>']),
        fn ($t) => $t->post(route('admin.promotions.send', $c)),
    ];

    Mail::fake();
    Subscriber::factory()->create();
    foreach ($calls as $call) {
        $call($this)->assertRedirect(route('login'));
        $call($this->actingAs($client))->assertForbidden();
        auth()->logout();
    }

    Mail::assertNothingQueued();
    expect($c->fresh()->isDraft())->toBeTrue();
});
