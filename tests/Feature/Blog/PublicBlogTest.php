<?php

use App\Models\Post;
use App\Models\User;

test('the blog lists only published posts, newest first', function () {
    Post::factory()->create(['title' => 'Older', 'slug' => 'older', 'published_at' => now()->subDays(5)]);
    Post::factory()->create(['title' => 'Newer', 'slug' => 'newer', 'published_at' => now()->subDay()]);
    Post::factory()->draft()->create(['title' => 'Draft', 'slug' => 'draft']);
    Post::factory()->create(['title' => 'Scheduled', 'slug' => 'scheduled', 'published_at' => now()->addDay()]);

    $this->get(route('blog.index'))->assertOk()->assertInertia(fn ($p) => $p
        ->component('public/blog/index')
        ->has('posts', 2)
        ->where('posts.0.title', 'Newer')
        ->where('posts.1.title', 'Older')
        ->where('posts.0.body', null));
});

test('a published post renders with its body', function () {
    $post = Post::factory()->create(['body' => '<p>Hello <strong>world</strong></p>']);

    $this->get(route('blog.show', $post))->assertOk()->assertInertia(fn ($p) => $p
        ->where('post.slug', $post->slug)->where('post.body', '<p>Hello <strong>world</strong></p>'));
});

test('drafts and unknown posts 404 for guests and clients', function () {
    $draft = Post::factory()->draft()->create();

    $this->get(route('blog.show', $draft))->assertNotFound();
    $this->actingAs(User::factory()->create())->get(route('blog.show', $draft))->assertNotFound();
    $this->get('/blog/nonsense')->assertNotFound();
});

test('the owner can preview a draft', function () {
    $draft = Post::factory()->draft()->create();

    $this->actingAs(User::factory()->owner()->create())->get(route('blog.show', $draft))
        ->assertOk()->assertInertia(fn ($p) => $p->where('post.published', false));
});

test('excerpt and reading time are derived from the body', function () {
    $post = Post::factory()->create(['body' => '<p>'.str_repeat('word ', 450).'</p>']);

    $this->get(route('blog.index'))->assertInertia(fn ($p) => $p
        ->where('posts.0.minutes', 2)
        ->where('posts.0.excerpt', fn ($e) => strlen($e) <= 113 && str_ends_with($e, '...')));
});

test('the home page carries up to six latest posts', function () {
    Post::factory()->count(8)->create();
    Post::factory()->draft()->create();

    $this->get(route('home'))->assertInertia(fn ($p) => $p->has('posts', 6));
});
