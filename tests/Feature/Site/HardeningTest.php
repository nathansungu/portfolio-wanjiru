<?php

use App\Models\Book;
use App\Models\Order;
use App\Models\Post;
use App\Models\Service;
use App\Models\Subscriber;
use App\Models\User;
use App\Services\SiteSettings;

test('responses carry baseline security headers', function () {
    $response = $this->get(route('home'));

    expect($response->headers->get('X-Frame-Options'))->toBe('SAMEORIGIN')
        ->and($response->headers->get('X-Content-Type-Options'))->toBe('nosniff')
        ->and($response->headers->get('Referrer-Policy'))->toBe('strict-origin-when-cross-origin');
});

test('HSTS is sent only over https', function () {
    expect($this->get(route('home'))->headers->has('Strict-Transport-Security'))->toBeFalse();
    expect($this->get('https://localhost/')->headers->has('Strict-Transport-Security'))->toBeTrue();
});

test('the sitemap lists public pages and only published content', function () {
    $post = Post::factory()->create();
    $draft = Post::factory()->draft()->create();
    $book = Book::factory()->create();
    $hidden = Book::factory()->unpublished()->create();
    $service = Service::factory()->create();

    $xml = $this->get(route('sitemap'))->assertOk()->assertHeader('Content-Type', 'application/xml')->getContent();

    expect($xml)->toContain(route('blog.show', $post))->toContain(route('shop.show', $book))->toContain(route('services.show', $service))
        ->and($xml)->not->toContain(route('blog.show', $draft))->not->toContain(route('shop.show', $hidden))
        ->and($xml)->not->toContain('/admin');
});

test('robots.txt hides private areas and points at the sitemap', function () {
    $this->get(route('robots'))->assertOk()->assertSee('Disallow: /admin')->assertSee('Disallow: /portal')->assertSee(route('sitemap'));
});

test('admin orders and subscribers are paginated', function () {
    $owner = User::factory()->owner()->create();
    Order::factory()->count(25)->create();
    Subscriber::factory()->count(30)->create();

    $this->actingAs($owner)->get(route('admin.orders.index'))->assertInertia(fn ($p) => $p
        ->has('orders', 20)->where('page.total', 25)->where('page.lastPage', 2));
    $this->actingAs($owner)->get(route('admin.orders.index', ['page' => 2]))->assertInertia(fn ($p) => $p->has('orders', 5));
    $this->actingAs($owner)->get(route('admin.promotions.index', ['tab' => 'subscribers']))->assertInertia(fn ($p) => $p
        ->has('subscribers', 25)->where('activeCount', 30)
        ->where('page.nextUrl', fn ($u) => str_contains($u, 'tab=subscribers')));
    $this->actingAs($owner)->get(route('admin.promotions.index', ['tab' => 'subscribers', 'page' => 2]))->assertInertia(fn ($p) => $p->has('subscribers', 5));
});

test('the client dashboard lists the latest orders only for that client', function () {
    $client = User::factory()->create();
    Order::factory()->for($client)->count(2)->create();
    Order::factory()->create();

    $this->actingAs($client)->get(route('portal.dashboard'))->assertInertia(fn ($p) => $p->has('orders', 2));
});

test('site settings are cached and refreshed on write', function () {
    $settings = app(SiteSettings::class);
    $settings->set('about.lead', 'One');
    expect($settings->get('about.lead'))->toBe('One');

    $settings->set('about.lead', 'Two');
    expect($settings->get('about.lead'))->toBe('Two')->and($settings->get('missing', 'fallback'))->toBe('fallback');
});

test('signed-in users are sent from the home page to their dashboard unless previewing as a visitor', function () {
    $owner = User::factory()->owner()->create();

    $this->actingAs($owner)->get(route('home'))->assertRedirect(route('dashboard'));
    $this->actingAs($owner)->get(route('home', ['preview' => 'public']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('public/home'));
});
