<?php

use App\Enums\OrderStatus;
use App\Models\Book;
use App\Models\Order;
use App\Models\User;
use App\Services\CartService;

beforeEach(function () {
    $this->client = User::factory()->create();
});

test('signed-in users skip the landing page', function () {
    $this->actingAs($this->client)->get(route('home'))->assertRedirect(route('dashboard'));
    $this->actingAs(User::factory()->owner()->create())->get(route('home'))->assertRedirect(route('dashboard'));
});

test('guests still get the landing page', function () {
    $this->get(route('home'))->assertOk()->assertInertia(fn ($p) => $p->component('public/home'));
});

test('the portal shop lists every published product with search and owned or cart flags', function () {
    $a = Book::factory()->create(['title' => 'Alpha Tax', 'category' => 'Tax']);
    $b = Book::factory()->create(['title' => 'Beta Audit', 'category' => 'Audit']);
    Book::factory()->unpublished()->create();
    $order = Order::factory()->for($this->client)->status(OrderStatus::Paid)->create();
    $order->items()->create(['book_id' => $a->id, 'title' => $a->title, 'price_kes' => 1]);
    $this->actingAs($this->client)->post(route('portal.cart.add', $b));

    $this->actingAs($this->client)->get(route('portal.shop.index'))->assertOk()->assertInertia(fn ($p) => $p
        ->component('portal/shop')->has('books', 2)
        ->where('books', fn ($books) => collect($books)->firstWhere('slug', $a->slug)['owned'] === true
            && collect($books)->firstWhere('slug', $b->slug)['inCart'] === true));

    $this->actingAs($this->client)->get(route('portal.shop.index', ['q' => 'beta']))->assertInertia(fn ($p) => $p->has('books', 1)->where('books.0.title', 'Beta Audit'));
    $this->actingAs($this->client)->get(route('portal.shop.index', ['category' => 'Tax']))->assertInertia(fn ($p) => $p->has('books', 1));
    $this->actingAs($this->client)->get(route('portal.shop.index', ['sort' => 'nope']))->assertSessionHasErrors('sort');
});

test('the portal shop needs a login', function () {
    $this->get(route('portal.shop.index'))->assertRedirect(route('login'));
});

test('order now adds the product and goes straight to the cart', function () {
    $book = Book::factory()->create();

    $this->actingAs($this->client)->post(route('portal.cart.add', $book), ['buy_now' => true])->assertRedirect(route('portal.cart.index'));

    expect(app(CartService::class)->count($this->client))->toBe(1);
});

test('add to cart without buy now stays on the page', function () {
    $book = Book::factory()->create();

    $this->actingAs($this->client)->from(route('portal.shop.index'))->post(route('portal.cart.add', $book))->assertRedirect(route('portal.shop.index'));
});

test('order now never reaches the cart for an unavailable product', function () {
    $hidden = Book::factory()->unpublished()->create();

    $this->actingAs($this->client)->from(route('portal.shop.index'))->post(route('portal.cart.add', $hidden), ['buy_now' => true])->assertRedirect(route('portal.shop.index'));
});
