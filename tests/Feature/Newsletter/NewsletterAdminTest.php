<?php

use App\Enums\CampaignStatus;
use App\Mail\CampaignMail;
use App\Mail\ConfirmSubscriptionMail;
use App\Models\Campaign;
use App\Models\Subscriber;
use App\Models\User;
use Illuminate\Support\Facades\Mail;

beforeEach(function () {
    Mail::fake();
    $this->owner = User::factory()->owner()->create();
});

// ---- Campaigns -------------------------------------------------------------

test('the owner can view a draft preview and a sent campaign', function () {
    $draft = Campaign::factory()->create(['subject' => 'Tax tips']);
    $sent = Campaign::factory()->sent()->create();

    $this->actingAs($this->owner)->get(route('admin.promotions.show', $draft))->assertOk()
        ->assertInertia(fn ($p) => $p->component('admin/promotions/show')->where('campaign.subject', 'Tax tips'));
    $this->actingAs($this->owner)->get(route('admin.promotions.show', $sent))->assertOk()
        ->assertInertia(fn ($p) => $p->where('campaign.status', 'sent'));
});

test('a test copy goes only to the owner, marked as a test', function () {
    Subscriber::factory()->count(2)->create();
    $c = Campaign::factory()->create(['subject' => 'Budget season']);

    $this->actingAs($this->owner)->post(route('admin.promotions.test', $c))->assertRedirect();

    Mail::assertQueuedCount(1);
    Mail::assertQueued(CampaignMail::class, fn ($m) => $m->hasTo($this->owner->email) && $m->subscriber === null);
    expect((new CampaignMail($c))->envelope()->subject)->toBe('[Test] Budget season')
        ->and($c->fresh()->isDraft())->toBeTrue();
});

test('duplicating makes a new draft with the same content and opens it for editing', function () {
    $sent = Campaign::factory()->sent()->create(['subject' => 'Q1 update', 'body' => '<p>Hello</p>']);

    $response = $this->actingAs($this->owner)->post(route('admin.promotions.duplicate', $sent));

    $copy = Campaign::latest('id')->first();
    $response->assertRedirect(route('admin.promotions.edit', $copy));
    expect($copy->id)->not->toBe($sent->id)
        ->and($copy->status)->toBe(CampaignStatus::Draft)
        ->and($copy->subject)->toBe('Q1 update')
        ->and($copy->body)->toBe('<p>Hello</p>')
        ->and($copy->sent_at)->toBeNull()
        ->and($sent->fresh()->status)->toBe(CampaignStatus::Sent);
    Mail::assertNothingQueued();
});

test('sending to new subscribers reaches only people who joined after it went out, once', function () {
    $this->travelTo(now()->subDays(3));
    $old = Subscriber::factory()->create(['confirmed_at' => now()]);
    $c = Campaign::factory()->sent()->create(['recipient_count' => 1]);
    $this->travelBack();

    $new = Subscriber::factory()->create(['confirmed_at' => now()->subDay()]);
    Subscriber::factory()->pending()->create();
    Subscriber::factory()->unsubscribed()->create(['confirmed_at' => now()->subDay()]);

    $this->actingAs($this->owner)->get(route('admin.promotions.index'))
        ->assertInertia(fn ($p) => $p->where('campaigns.0.newSubscribers', 1));

    $this->actingAs($this->owner)->post(route('admin.promotions.send-to-new', $c))->assertRedirect();
    Mail::assertQueuedCount(1);
    Mail::assertQueued(CampaignMail::class, fn ($m) => $m->hasTo($new->email));
    Mail::assertNotQueued(CampaignMail::class, fn ($m) => $m->hasTo($old->email));
    expect($c->fresh())->recipient_count->toBe(2)->topped_up_at->not->toBeNull();

    // Pressing again does nothing: nobody new since.
    $this->actingAs($this->owner)->post(route('admin.promotions.send-to-new', $c))->assertRedirect();
    Mail::assertQueuedCount(1);

    // Someone who joins later gets it on the next press, and only them.
    $this->travel(1)->minutes();
    $later = Subscriber::factory()->create(['confirmed_at' => now()]);
    $this->travel(1)->minutes();
    $this->actingAs($this->owner)->post(route('admin.promotions.send-to-new', $c));
    Mail::assertQueuedCount(2);
    Mail::assertQueued(CampaignMail::class, fn ($m) => $m->hasTo($later->email));
});

test('drafts cannot be sent to "new subscribers"', function () {
    Subscriber::factory()->create();
    $draft = Campaign::factory()->create();

    $this->actingAs($this->owner)->post(route('admin.promotions.send-to-new', $draft))->assertRedirect();

    Mail::assertNothingQueued();
    expect($draft->fresh()->isDraft())->toBeTrue();
});

test('a sent campaign still cannot be edited, re-sent to everyone or deleted', function () {
    Subscriber::factory()->create();
    $sent = Campaign::factory()->sent()->create();

    $this->actingAs($this->owner)->get(route('admin.promotions.edit', $sent))->assertNotFound();
    $this->actingAs($this->owner)->post(route('admin.promotions.send', $sent));
    $this->actingAs($this->owner)->delete(route('admin.promotions.destroy', $sent))->assertStatus(422);

    Mail::assertNothingQueued();
    expect($sent->fresh())->not->toBeNull();
});

// ---- Subscribers -----------------------------------------------------------

test('subscribers can be searched and filtered by status', function () {
    Subscriber::factory()->create(['email' => 'amina@example.com']);
    Subscriber::factory()->pending()->create(['email' => 'brian@example.com']);
    Subscriber::factory()->unsubscribed()->create(['email' => 'carol@example.com']);

    $list = fn (array $q) => $this->actingAs($this->owner)->get(route('admin.promotions.index', ['tab' => 'subscribers', ...$q]));

    $list(['q' => 'AMINA'])->assertInertia(fn ($p) => $p->has('subscribers', 1)->where('subscribers.0.email', 'amina@example.com')->where('filters.q', 'AMINA'));
    $list(['status' => 'pending'])->assertInertia(fn ($p) => $p->has('subscribers', 1)->where('subscribers.0.email', 'brian@example.com'));
    $list(['status' => 'unsubscribed'])->assertInertia(fn ($p) => $p->has('subscribers', 1)->where('subscribers.0.email', 'carol@example.com'));
    $list(['status' => 'subscribed'])->assertInertia(fn ($p) => $p->has('subscribers', 1)->where('subscribers.0.email', 'amina@example.com'));
    $list(['status' => 'bogus'])->assertInertia(fn ($p) => $p->has('subscribers', 3)->where('filters.status', null));
    $list(['q' => '%'])->assertInertia(fn ($p) => $p->has('subscribers', 0));
});

test('the owner can unsubscribe an active subscriber', function () {
    $s = Subscriber::factory()->create();

    $this->actingAs($this->owner)->post(route('admin.subscribers.unsubscribe', $s))->assertRedirect();

    expect($s->fresh()->status())->toBe('unsubscribed');
});

test('resending a confirmation emails the link but does not subscribe them', function () {
    $pending = Subscriber::factory()->pending()->create();

    $this->actingAs($this->owner)->post(route('admin.subscribers.confirmation', $pending))->assertRedirect();

    Mail::assertQueued(ConfirmSubscriptionMail::class, fn ($m) => $m->hasTo($pending->email));
    expect($pending->fresh())->status()->toBe('pending')->confirmation_sent_at->not->toBeNull();
});

test('confirmation re-sends are limited to one a day', function () {
    $s = Subscriber::factory()->unsubscribed()->create();

    $this->actingAs($this->owner)->post(route('admin.subscribers.confirmation', $s));
    $this->actingAs($this->owner)->post(route('admin.subscribers.confirmation', $s));
    Mail::assertQueuedCount(1);
    expect($s->fresh()->status())->toBe('unsubscribed');

    $this->actingAs($this->owner)->get(route('admin.promotions.index', ['tab' => 'subscribers']))
        ->assertInertia(fn ($p) => $p->where('subscribers.0.canResendConfirmation', false));

    $this->travel(25)->hours();
    $this->actingAs($this->owner)->post(route('admin.subscribers.confirmation', $s));
    Mail::assertQueuedCount(2);
});

test('active subscribers are never sent a confirmation', function () {
    $s = Subscriber::factory()->create();

    $this->actingAs($this->owner)->post(route('admin.subscribers.confirmation', $s));

    Mail::assertNothingQueued();
});

test('inviting adds a pending subscriber who must confirm', function () {
    $this->actingAs($this->owner)->post(route('admin.subscribers.store'), ['email' => ' New@Example.com '])
        ->assertRedirect()->assertSessionHasNoErrors();

    $s = Subscriber::sole();
    expect($s->email)->toBe('new@example.com')->and($s->status())->toBe('pending')->and($s->token)->toHaveLength(40);
    Mail::assertQueued(ConfirmSubscriptionMail::class, fn ($m) => $m->hasTo('new@example.com'));
});

test('inviting an existing subscriber or spamming an address is refused', function () {
    Subscriber::factory()->create(['email' => 'on@example.com']);
    $this->actingAs($this->owner)->post(route('admin.subscribers.store'), ['email' => 'on@example.com'])->assertSessionHasErrors('email');

    $this->actingAs($this->owner)->post(route('admin.subscribers.store'), ['email' => 'twice@example.com'])->assertSessionHasNoErrors();
    $this->actingAs($this->owner)->post(route('admin.subscribers.store'), ['email' => 'twice@example.com'])->assertSessionHasErrors('email');
    $this->actingAs($this->owner)->post(route('admin.subscribers.store'), ['email' => 'not-an-email'])->assertSessionHasErrors('email');

    Mail::assertQueuedCount(1);
});

test('fixing an email invites the corrected address and removes the wrong one', function () {
    $typo = Subscriber::factory()->pending()->create(['email' => 'jane@gmial.com']);

    $this->actingAs($this->owner)->put(route('admin.subscribers.email', $typo), ['email' => 'Jane@Gmail.com'])
        ->assertRedirect()->assertSessionHasNoErrors();

    expect(Subscriber::find($typo->id))->toBeNull();
    $fixed = Subscriber::sole();
    expect($fixed->email)->toBe('jane@gmail.com')->and($fixed->status())->toBe('pending')->and($fixed->token)->not->toBe($typo->token);
    Mail::assertQueued(ConfirmSubscriptionMail::class, fn ($m) => $m->hasTo('jane@gmail.com'));
});

test('fixing an email refuses taken addresses and unsubscribed people', function () {
    Subscriber::factory()->create(['email' => 'taken@example.com']);
    $s = Subscriber::factory()->create();
    $gone = Subscriber::factory()->unsubscribed()->create();

    $this->actingAs($this->owner)->put(route('admin.subscribers.email', $s), ['email' => 'taken@example.com'])->assertSessionHasErrors('email');
    $this->actingAs($this->owner)->put(route('admin.subscribers.email', $gone), ['email' => 'new@example.com'])->assertSessionHasErrors('email');

    expect(Subscriber::count())->toBe(3);
    Mail::assertNothingQueued();
});

test('deleting a subscriber erases them', function () {
    $s = Subscriber::factory()->create();

    $this->actingAs($this->owner)->delete(route('admin.subscribers.destroy', $s))->assertRedirect();

    expect(Subscriber::count())->toBe(0);
});

test('the public subscribe form still limits confirmation emails', function () {
    $this->post(route('newsletter.subscribe'), ['email' => 'pub@example.com']);
    $this->post(route('newsletter.subscribe'), ['email' => 'pub@example.com']);

    Mail::assertQueuedCount(1);
    expect(Subscriber::sole()->confirmation_sent_at)->not->toBeNull();
});

test('clients and guests cannot use any of the new controls', function () {
    $c = Campaign::factory()->sent()->create();
    $s = Subscriber::factory()->create();
    $client = User::factory()->create();

    $calls = [
        fn ($t) => $t->get(route('admin.promotions.show', $c)),
        fn ($t) => $t->post(route('admin.promotions.test', $c)),
        fn ($t) => $t->post(route('admin.promotions.duplicate', $c)),
        fn ($t) => $t->post(route('admin.promotions.send-to-new', $c)),
        fn ($t) => $t->post(route('admin.subscribers.store'), ['email' => 'x@example.com']),
        fn ($t) => $t->post(route('admin.subscribers.unsubscribe', $s)),
        fn ($t) => $t->post(route('admin.subscribers.confirmation', $s)),
        fn ($t) => $t->put(route('admin.subscribers.email', $s), ['email' => 'y@example.com']),
        fn ($t) => $t->delete(route('admin.subscribers.destroy', $s)),
    ];

    foreach ($calls as $call) {
        $call($this)->assertRedirect(route('login'));
        $call($this->actingAs($client))->assertForbidden();
        auth()->logout();
    }

    expect(Campaign::count())->toBe(1)->and($s->fresh()->isActive())->toBeTrue();
    Mail::assertNothingQueued();
});
