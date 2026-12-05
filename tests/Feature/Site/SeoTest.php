<?php

use App\Models\Book;
use App\Models\Post;
use App\Models\User;

test('public pages render their title, description and share tags on the server', function () {
    $post = Post::factory()->create(['title' => 'VAT made simple']);

    $html = $this->get(route('blog.show', $post))->assertOk()->getContent();

    expect($html)
        ->toContain('>VAT made simple | '.e(config('app.name')).'</title>')
        ->toContain('property="og:title"')
        ->toContain('property="og:image" content="http')
        ->toContain('rel="canonical" href="'.route('blog.show', $post).'"')
        ->toContain('content="index, follow"')
        ->toContain('content="article"');
});

test('every public page sets its own seo prop', function (string $route) {
    $this->get(route($route))->assertInertia(fn ($p) => $p
        ->where('seo.index', true)
        ->where('seo.description', fn ($d) => $d !== config('seo.description') || $route === 'home'));
})->with(['home', 'about', 'contact', 'book', 'services.index', 'blog.index', 'shop.index', 'expertise.index', 'privacy']);

test('the home page uses the site name as its title', function () {
    $this->get(route('home'))->assertInertia(fn ($p) => $p->where('seo.fullTitle', config('app.name')));
});

test('product pages are typed as products', function () {
    $book = Book::factory()->create();

    $this->get(route('shop.show', $book))->assertInertia(fn ($p) => $p->where('seo.type', 'product'));
});

test('private pages are not indexed', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('portal.orders.index'))
        ->assertInertia(fn ($p) => $p->where('seo.index', false));
});

test('draft previews are not indexed', function () {
    $owner = User::factory()->owner()->create();
    $draft = Post::factory()->draft()->create();

    $this->actingAs($owner)->get(route('blog.show', $draft))->assertInertia(fn ($p) => $p->where('seo.index', false));
});
