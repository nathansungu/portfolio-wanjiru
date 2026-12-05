<?php

use App\Models\Post;
use App\Models\User;

function postPayload(array $o = []): array
{
    return array_merge([
        'title' => 'Five KRA deadlines', 'category' => 'Tax', 'body' => '<p>Dates matter.</p>', 'publish' => true,
    ], $o);
}

beforeEach(fn () => $this->owner = User::factory()->owner()->create());

test('the owner can publish a post and the body is sanitized', function () {
    $this->actingAs($this->owner)->post(route('admin.posts.store'), postPayload([
        'body' => '<p onclick="x()">Hi</p><script>alert(1)</script><h2>Sub</h2>',
    ]))->assertRedirect(route('admin.posts.index'));

    $post = Post::sole();
    expect($post->slug)->toBe('five-kra-deadlines')
        ->and($post->isPublished())->toBeTrue()
        ->and($post->body)->toBe('<p>Hi</p><h2>Sub</h2>');
});

test('saving as a draft leaves it unpublished', function () {
    $this->actingAs($this->owner)->post(route('admin.posts.store'), postPayload(['publish' => false]));

    expect(Post::sole()->published_at)->toBeNull();
});

test('slugs are unique and stay stable on edit', function () {
    $this->actingAs($this->owner)->post(route('admin.posts.store'), postPayload());
    $this->actingAs($this->owner)->post(route('admin.posts.store'), postPayload());

    expect(Post::orderBy('id')->pluck('slug')->all())->toBe(['five-kra-deadlines', 'five-kra-deadlines-2']);

    $first = Post::orderBy('id')->first();
    $this->actingAs($this->owner)->put(route('admin.posts.update', $first), postPayload(['title' => 'Renamed entirely']));

    expect($first->fresh())->slug->toBe('five-kra-deadlines')->title->toBe('Renamed entirely');
});

test('re-saving a published post keeps its original publish date', function () {
    $post = Post::factory()->create(['published_at' => now()->subDays(10)]);
    $original = $post->published_at->timestamp;

    $this->actingAs($this->owner)->put(route('admin.posts.update', $post), postPayload());

    expect($post->fresh()->published_at->timestamp)->toBe($original);
});

test('unpublishing and republishing', function () {
    $post = Post::factory()->create();

    $this->actingAs($this->owner)->patch(route('admin.posts.publish', $post), ['published' => false])->assertRedirect();
    expect($post->fresh()->published_at)->toBeNull();

    $this->actingAs($this->owner)->patch(route('admin.posts.publish', $post), ['published' => true]);
    expect($post->fresh()->isPublished())->toBeTrue();
});

test('the owner can delete a post', function () {
    $post = Post::factory()->create();

    $this->actingAs($this->owner)->delete(route('admin.posts.destroy', $post))->assertRedirect(route('admin.posts.index'));

    expect(Post::count())->toBe(0);
});

test('validation requires a title, category and real body text', function () {
    $this->actingAs($this->owner)->post(route('admin.posts.store'), postPayload(['title' => '', 'category' => '']))
        ->assertSessionHasErrors(['title', 'category']);

    $this->actingAs($this->owner)->post(route('admin.posts.store'), postPayload(['body' => '<p> </p>']))
        ->assertSessionHasErrors('body');

    expect(Post::count())->toBe(0);
});

test('admin pages render for the owner', function () {
    $post = Post::factory()->create();

    $this->actingAs($this->owner)->get(route('admin.posts.index'))->assertOk()->assertInertia(fn ($p) => $p->has('posts', 1));
    $this->actingAs($this->owner)->get(route('admin.posts.create'))->assertOk();
    $this->actingAs($this->owner)->get(route('admin.posts.edit', $post))->assertOk()
        ->assertInertia(fn ($p) => $p->where('post.body', $post->body));
});

test('clients and guests are locked out of every admin post route', function () {
    $post = Post::factory()->create();
    $client = User::factory()->create();

    $calls = [
        fn ($t) => $t->get(route('admin.posts.index')),
        fn ($t) => $t->get(route('admin.posts.create')),
        fn ($t) => $t->post(route('admin.posts.store'), postPayload()),
        fn ($t) => $t->get(route('admin.posts.edit', $post)),
        fn ($t) => $t->put(route('admin.posts.update', $post), postPayload()),
        fn ($t) => $t->patch(route('admin.posts.publish', $post), ['published' => false]),
        fn ($t) => $t->delete(route('admin.posts.destroy', $post)),
    ];

    foreach ($calls as $call) {
        $call($this)->assertRedirect(route('login'));
        $call($this->actingAs($client))->assertForbidden();
        auth()->logout();
    }

    expect(Post::count())->toBe(1)->and($post->fresh()->isPublished())->toBeTrue();
});
