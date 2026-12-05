<?php

use App\Enums\OrderStatus;
use App\Models\Book;
use App\Models\Order;
use App\Models\User;

function bookPayload(array $o = []): array
{
    return array_merge([
        'title' => 'Payroll Basics', 'category' => 'Tax', 'price_kes' => 1400, 'pages' => 50,
        'description' => 'How payroll works.', 'inclusions' => ['PAYE tables', 'Templates'], 'is_published' => true,
    ], $o);
}

beforeEach(fn () => $this->owner = User::factory()->owner()->create());

test('the owner can add a book with a unique slug and cover colour', function () {
    $this->actingAs($this->owner)->post(route('admin.books.store'), bookPayload())->assertRedirect(route('admin.books.index'));
    $this->actingAs($this->owner)->post(route('admin.books.store'), bookPayload())->assertRedirect();

    expect(Book::orderBy('id')->pluck('slug')->all())->toBe(['payroll-basics', 'payroll-basics-2'])
        ->and(Book::first()->cover_color)->toStartWith('#');
});

test('editing keeps the slug stable', function () {
    $book = Book::factory()->create(['slug' => 'keep-me']);

    $this->actingAs($this->owner)->post(route('admin.books.update', $book), bookPayload(['title' => 'Entirely New']))->assertRedirect();

    expect($book->fresh())->slug->toBe('keep-me')->title->toBe('Entirely New')->price_kes->toBe(1400);
});

test('book validation', function () {
    $this->actingAs($this->owner)->post(route('admin.books.store'), bookPayload(['title' => '', 'price_kes' => 0, 'inclusions' => []]))
        ->assertSessionHasErrors(['title', 'price_kes', 'inclusions']);
});

test('the owner can publish and unpublish', function () {
    $book = Book::factory()->create();

    $this->actingAs($this->owner)->patch(route('admin.books.publish', $book), ['published' => false])->assertRedirect();
    expect($book->fresh()->is_published)->toBeFalse();
});

test('owner pages render and the dashboard shows book sales', function () {
    $book = Book::factory()->create();
    $order = Order::factory()->create(['total_kes' => 2500]);
    $order->items()->create(['book_id' => $book->id, 'title' => $book->title, 'price_kes' => 2500]);
    Order::factory()->status(OrderStatus::Failed)->create(['total_kes' => 9000]);

    $this->actingAs($this->owner)->get(route('admin.books.index'))->assertOk()->assertInertia(fn ($p) => $p->has('books', 1));
    $this->actingAs($this->owner)->get(route('admin.books.create'))->assertOk();
    $this->actingAs($this->owner)->get(route('admin.books.edit', $book))->assertOk();
    $this->actingAs($this->owner)->get(route('admin.orders.index'))->assertOk()->assertInertia(fn ($p) => $p->has('orders', 2));
    $this->actingAs($this->owner)->get(route('admin.dashboard'))->assertInertia(fn ($p) => $p->where('stats.2.value', 'KES 2,500'));
});

test('clients and guests are locked out of every admin shop route', function () {
    $book = Book::factory()->create();
    $client = User::factory()->create();

    $calls = [
        fn ($t) => $t->get(route('admin.books.index')),
        fn ($t) => $t->get(route('admin.books.create')),
        fn ($t) => $t->post(route('admin.books.store'), bookPayload()),
        fn ($t) => $t->get(route('admin.books.edit', $book)),
        fn ($t) => $t->post(route('admin.books.update', $book), bookPayload()),
        fn ($t) => $t->patch(route('admin.books.publish', $book), ['published' => false]),
        fn ($t) => $t->get(route('admin.orders.index')),
    ];

    foreach ($calls as $call) {
        $call($this)->assertRedirect(route('login'));
        $call($this->actingAs($client))->assertForbidden();
        auth()->logout();
    }

    expect(Book::count())->toBe(1)->and($book->fresh()->is_published)->toBeTrue();
});
