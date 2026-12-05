<?php

use App\Enums\OrderStatus;
use App\Events\OrderPaid;
use App\Listeners\SendOrderReceipt;
use App\Mail\OrderReceipt;
use App\Models\Book;
use App\Models\Order;
use App\Models\User;
use App\Services\CartService;
use App\Services\Payments\PaymentGateway;
use App\Services\Payments\PaymentResult;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;

beforeEach(function () {
    $this->client = User::factory()->create();
    $this->book = Book::factory()->create(['price_kes' => 1500]);
});

function pay(array $o = []): array
{
    return array_merge(['payment_method' => 'mpesa', 'phone' => '0712 345 678'], $o);
}

test('guests cannot use the cart or checkout', function () {
    $this->post(route('portal.cart.add', $this->book))->assertRedirect(route('login'));
    $this->get(route('portal.cart.index'))->assertRedirect(route('login'));
    $this->post(route('portal.checkout'), pay())->assertRedirect(route('login'));
});

test('a client can add and remove a book and the count is shared', function () {
    $this->actingAs($this->client)->post(route('portal.cart.add', $this->book))->assertRedirect();

    $this->actingAs($this->client)->get(route('portal.cart.index'))->assertOk()->assertInertia(fn ($p) => $p
        ->component('portal/cart')->has('books', 1)->where('totalKes', 1500)->where('cartCount', 1));

    $this->actingAs($this->client)->delete(route('portal.cart.remove', $this->book))->assertRedirect();
    $this->actingAs($this->client)->get(route('portal.cart.index'))->assertInertia(fn ($p) => $p->has('books', 0)->where('cartCount', 0));
});

test('adding twice does not duplicate and unpublished books cannot be added', function () {
    $hidden = Book::factory()->unpublished()->create();

    $this->actingAs($this->client)->post(route('portal.cart.add', $this->book));
    $this->actingAs($this->client)->post(route('portal.cart.add', $this->book));
    $this->actingAs($this->client)->post(route('portal.cart.add', $hidden));

    expect(app(CartService::class)->count($this->client))->toBe(1);
});

test('checkout creates a paid order, clears the cart and grants the library', function () {
    Event::fake([OrderPaid::class]);
    $second = Book::factory()->create(['price_kes' => 1200]);

    $this->actingAs($this->client)->post(route('portal.cart.add', $this->book));
    $this->actingAs($this->client)->post(route('portal.cart.add', $second));

    $response = $this->actingAs($this->client)->post(route('portal.checkout'), pay());

    $order = Order::sole();
    $response->assertRedirect(route('portal.orders.show', $order));
    expect($order->status)->toBe(OrderStatus::Paid)
        ->and($order->total_kes)->toBe(2700)
        ->and($order->items)->toHaveCount(2)
        ->and($order->phone)->toBe('0712345678')
        ->and($order->reference)->toStartWith('ORD-')
        ->and($order->paid_at)->not->toBeNull();

    Event::assertDispatched(OrderPaid::class);
    expect(app(CartService::class)->count($this->client))->toBe(0)
        ->and(Book::ownedBy($this->client)->count())->toBe(2);
});

test('order items snapshot the price at purchase time', function () {
    $this->actingAs($this->client)->post(route('portal.cart.add', $this->book));
    $this->actingAs($this->client)->post(route('portal.checkout'), pay());

    $this->book->update(['price_kes' => 9999, 'title' => 'Renamed']);

    $item = Order::sole()->items->first();
    expect($item->price_kes)->toBe(1500)->and($item->title)->not->toBe('Renamed');
});

test('the receipt is emailed', function () {
    Mail::fake();
    $order = Order::factory()->for($this->client)->create();

    (new SendOrderReceipt)->handle(new OrderPaid($order));

    Mail::assertQueued(OrderReceipt::class, fn ($m) => $m->hasTo($this->client->email));
});

test('an owned book cannot be added or re-bought', function () {
    $this->actingAs($this->client)->post(route('portal.cart.add', $this->book));
    $this->actingAs($this->client)->post(route('portal.checkout'), pay());

    $this->actingAs($this->client)->post(route('portal.cart.add', $this->book));

    expect(app(CartService::class)->count($this->client))->toBe(0);
    $this->actingAs($this->client)->get(route('shop.show', $this->book))->assertInertia(fn ($p) => $p->where('book.owned', true));
});

test('books that become unpublished or owned drop out of a stale cart', function () {
    $this->actingAs($this->client)->post(route('portal.cart.add', $this->book));
    $this->book->update(['is_published' => false]);

    $this->actingAs($this->client)->post(route('portal.checkout'), pay())->assertSessionHasErrors('cart');
    expect(Order::count())->toBe(0);
});

test('an empty cart cannot be checked out', function () {
    $this->actingAs($this->client)->post(route('portal.checkout'), pay())->assertSessionHasErrors('cart');
});

test('checkout validation', function () {
    $this->actingAs($this->client)->post(route('portal.cart.add', $this->book));

    $this->actingAs($this->client)->post(route('portal.checkout'), ['payment_method' => 'bitcoin'])->assertSessionHasErrors('payment_method');
    $this->actingAs($this->client)->post(route('portal.checkout'), ['payment_method' => 'mpesa'])->assertSessionHasErrors('phone');
    $this->actingAs($this->client)->post(route('portal.checkout'), pay(['phone' => '12345']))->assertSessionHasErrors('phone');

    foreach (['0712345678', '+254712345678', '254112345678', '0112 345 678'] as $phone) {
        $this->actingAs($this->client)->post(route('portal.cart.add', $this->book));
        $this->actingAs($this->client)->post(route('portal.checkout'), pay(['phone' => $phone]))->assertSessionHasNoErrors();
        Order::query()->delete();
        $this->actingAs($this->client)->post(route('portal.cart.add', $this->book));
    }

    $this->actingAs($this->client)->post(route('portal.checkout'), ['payment_method' => 'card', 'phone' => '0712345678'])->assertSessionHasErrors('payment_method');
});

test('a failed payment records a failed order, keeps the cart and grants nothing', function () {
    $this->app->bind(PaymentGateway::class, fn () => new class implements PaymentGateway
    {
        public function initiate(Order $order): PaymentResult
        {
            return PaymentResult::failed('Declined.');
        }

        public function query(Order $order): PaymentResult
        {
            return PaymentResult::failed('Declined.');
        }
    });
    $this->actingAs($this->client)->post(route('portal.cart.add', $this->book));

    $this->actingAs($this->client)->post(route('portal.checkout'), pay())->assertSessionHasErrors(['phone' => 'Declined.']);

    expect(Order::sole()->status)->toBe(OrderStatus::Failed)
        ->and(Book::ownedBy($this->client)->count())->toBe(0)
        ->and(app(CartService::class)->count($this->client))->toBe(1);
});

test('clients see only their own orders', function () {
    $mine = Order::factory()->for($this->client)->create();
    $theirs = Order::factory()->create();

    $this->actingAs($this->client)->get(route('portal.orders.show', $mine))->assertOk();
    $this->actingAs($this->client)->get(route('portal.orders.show', $theirs))->assertForbidden();
    $this->actingAs(User::factory()->owner()->create())->get(route('portal.orders.show', $theirs))->assertOk();
});
