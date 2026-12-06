<?php

use App\Models\Book;
use App\Models\User;
use App\Services\AvailabilityService;
use Database\Seeders\BookSeeder;

test('the shop lists only published books and their categories', function () {
    Book::factory()->create(['title' => 'Tax One', 'slug' => 'tax-one', 'category' => 'Tax']);
    Book::factory()->create(['title' => 'Audit One', 'slug' => 'audit-one', 'category' => 'Audit']);
    Book::factory()->unpublished()->create(['category' => 'Hidden']);

    $this->get(route('shop.index'))->assertOk()->assertInertia(fn ($p) => $p
        ->component('public/shop/index')
        ->has('books', 2)
        ->where('categories', ['Audit', 'Tax']));
});

test('search, category and sort narrow the results', function () {
    Book::factory()->create(['title' => 'Cheap Tax', 'slug' => 'a', 'category' => 'Tax', 'price_kes' => 500, 'description' => 'about VAT']);
    Book::factory()->create(['title' => 'Pricey Tax', 'slug' => 'b', 'category' => 'Tax', 'price_kes' => 2500, 'description' => 'about PAYE']);
    Book::factory()->create(['title' => 'Ledger', 'slug' => 'c', 'category' => 'Bookkeeping', 'price_kes' => 900, 'description' => 'books']);

    $this->get(route('shop.index', ['category' => 'Tax']))->assertInertia(fn ($p) => $p->has('books', 2));
    $this->get(route('shop.index', ['q' => 'paye']))->assertInertia(fn ($p) => $p->has('books', 1)->where('books.0.title', 'Pricey Tax'));
    $this->get(route('shop.index', ['sort' => 'price_desc']))->assertInertia(fn ($p) => $p->where('books.0.title', 'Pricey Tax'));
    $this->get(route('shop.index', ['sort' => 'price_asc']))->assertInertia(fn ($p) => $p->where('books.0.title', 'Cheap Tax'));
    $this->get(route('shop.index', ['q' => 'zzz']))->assertInertia(fn ($p) => $p->has('books', 0));
});

test('invalid sort values are rejected', function () {
    $this->get(route('shop.index', ['sort' => 'drop table']))->assertSessionHasErrors('sort');
});

test('book pages render and unpublished or unknown books 404', function () {
    $book = Book::factory()->create();
    $hidden = Book::factory()->unpublished()->create();

    $this->get(route('shop.show', $book))->assertOk()->assertInertia(fn ($p) => $p
        ->where('book.slug', $book->slug)->where('book.owned', false)->where('book.inCart', false));
    $this->get(route('shop.show', $hidden))->assertNotFound();
    $this->get('/shop/nonsense')->assertNotFound();
});

test('the book payload never exposes the file path', function () {
    $book = Book::factory()->withFile()->create();

    $response = $this->get(route('shop.show', $book))->assertOk();

    expect($response->getContent())->not->toContain($book->file_path);
});

test('log in to add sends guests to login and back to the book', function () {
    $book = Book::factory()->create();

    $this->get(route('shop.start', $book))->assertRedirect(route('login'));
    $this->actingAs(User::factory()->create())->get(route('shop.start', $book))->assertRedirect(route('shop.show', $book));
});

test('the book seeder is idempotent', function () {
    $this->seed(BookSeeder::class);
    $this->seed(BookSeeder::class);

    expect(Book::count())->toBe(4);
});

test('the home page features only the newest published book', function () {
    Book::factory()->count(3)->create();
    $newest = Book::factory()->create();
    Book::factory()->unpublished()->create();

    $this->get(route('home'))->assertInertia(fn ($p) => $p
        ->missing('books')
        ->where('featuredBook.id', $newest->id));
});

test('the home page has no featured book when none is published', function () {
    Book::factory()->unpublished()->create();

    $this->get(route('home'))->assertInertia(fn ($p) => $p->where('featuredBook', null));
});

test('the home page links the next free slot to that day on the booking page', function () {
    $this->get(route('home'))->assertInertia(function ($p) {
        $slot = app(AvailabilityService::class)->nextFreeSlot();

        $slot === null
            ? $p->where('nextSlot', null)
            : $p->where('nextSlot', ['date' => $slot->format('Y-m-d'), 'label' => $slot->format('D j M'), 'time' => $slot->format('H:i')]);
    });
});
