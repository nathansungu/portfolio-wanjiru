<?php

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\UserRole;
use App\Events\OrderPaid;
use App\Mail\AccountInvite;
use App\Mail\OrderReceipt;
use App\Models\Book;
use App\Models\Order;
use App\Models\User;
use App\Services\Payments\PaymentGateway;
use App\Services\Payments\PaymentResult;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;

/** Swaps in a gateway that answers initiate/query with fixed results. */
function fakeGateway(PaymentResult $initiate, ?PaymentResult $query = null): void
{
    app()->bind(PaymentGateway::class, fn () => new class($initiate, $query ?? $initiate) implements PaymentGateway
    {
        public function __construct(private PaymentResult $i, private PaymentResult $q) {}

        public function initiate(Order $order): PaymentResult
        {
            return $this->i;
        }

        public function query(Order $order): PaymentResult
        {
            return $this->q;
        }
    });
}

function orderWithBook(User $user, OrderStatus $status, array $o = []): Order
{
    $order = Order::factory()->for($user)->status($status)->create(array_merge(['total_kes' => 1500, 'payment_reference' => null], $o));
    $order->items()->create(['book_id' => Book::factory()->create(['price_kes' => 1500])->id, 'title' => 'T', 'price_kes' => 1500]);

    return $order;
}

function manualPayload(array $o = []): array
{
    return array_merge([
        'name' => 'Jane Wambui', 'email' => 'jane@example.test', 'book_ids' => [],
        'payment' => 'paid', 'payment_method' => 'cash', 'reference' => 'RCPT-1', 'notes' => 'Paid at the office',
    ], $o);
}

beforeEach(function () {
    $this->owner = User::factory()->owner()->create();
    $this->client = User::factory()->create();
    $this->books = Book::factory()->count(2)->sequence(['price_kes' => 1000], ['price_kes' => 2500])->create();
});

test('the owner can record a paid order for a new client at catalogue price', function () {
    Mail::fake();

    $this->actingAs($this->owner)
        ->post(route('admin.orders.store'), manualPayload(['book_ids' => $this->books->pluck('id')->all()]))
        ->assertRedirect(route('admin.orders.index'));

    $user = User::where('email', 'jane@example.test')->firstOrFail();
    $order = Order::firstOrFail();

    expect($user->role)->toBe(UserRole::Client)
        ->and($order)
        ->user_id->toBe($user->id)
        ->status->toBe(OrderStatus::Paid)
        ->payment_method->toBe(PaymentMethod::Cash)
        ->payment_reference->toBe('RCPT-1')
        ->total_kes->toBe(3500)
        ->recorded_by->toBe($this->owner->id)
        ->notes->toBe('Paid at the office')
        ->and($order->items)->toHaveCount(2)
        ->and(Book::ownedBy($user)->count())->toBe(2);

    Mail::assertQueued(AccountInvite::class, fn ($m) => $m->user->is($user));
    Mail::assertQueued(OrderReceipt::class);
});

test('an existing email gets the order without a new account or invite', function () {
    Mail::fake();

    $this->actingAs($this->owner)
        ->post(route('admin.orders.store'), manualPayload(['email' => strtoupper($this->client->email), 'reference' => '', 'book_ids' => [$this->books[0]->id]]))
        ->assertRedirect();

    expect(User::count())->toBe(2)
        ->and(Order::first())->user_id->toBe($this->client->id)->payment_reference->toBeNull();

    Mail::assertNotQueued(AccountInvite::class);
});

test('a prompt order sends an M-Pesa push and stays pending', function () {
    fakeGateway(PaymentResult::pending('ws_CO_9'));

    $this->actingAs($this->owner)
        ->post(route('admin.orders.store'), manualPayload(['payment' => 'prompt', 'phone' => '0712 345 678', 'book_ids' => [$this->books[1]->id]]))
        ->assertRedirect(route('admin.orders.index'));

    expect(Order::first())
        ->status->toBe(OrderStatus::Pending)
        ->payment_method->toBe(PaymentMethod::Mpesa)
        ->phone->toBe('0712345678')
        ->checkout_request_id->toBe('ws_CO_9')
        ->total_kes->toBe(2500);
});

test('manual order validation', function () {
    $owned = orderWithBook($this->client, OrderStatus::Paid);
    $unpublished = Book::factory()->create(['is_published' => false]);

    $this->actingAs($this->owner)->post(route('admin.orders.store'), manualPayload())->assertSessionHasErrors('book_ids');
    $this->actingAs($this->owner)->post(route('admin.orders.store'), manualPayload(['book_ids' => [$unpublished->id]]))->assertSessionHasErrors('book_ids.0');
    $this->actingAs($this->owner)->post(route('admin.orders.store'), manualPayload(['book_ids' => [$this->books[0]->id], 'payment_method' => 'mpesa']))->assertSessionHasErrors('payment_method');
    $this->actingAs($this->owner)->post(route('admin.orders.store'), manualPayload(['book_ids' => [$this->books[0]->id], 'payment' => 'prompt']))->assertSessionHasErrors('phone');
    $this->actingAs($this->owner)->post(route('admin.orders.store'), manualPayload(['book_ids' => [$this->books[0]->id], 'email' => $this->owner->email]))->assertSessionHasErrors('email');
    $this->actingAs($this->owner)->post(route('admin.orders.store'), manualPayload([
        'email' => $this->client->email, 'book_ids' => [$owned->items->first()->book_id],
    ]))->assertSessionHasErrors('book_ids');

    expect(Order::count())->toBe(1);
});

test('the owner can mark a pending or failed order as paid', function () {
    Event::fake([OrderPaid::class]);
    $pending = orderWithBook($this->client, OrderStatus::Pending);
    $failed = orderWithBook($this->client, OrderStatus::Failed);

    $this->actingAs($this->owner)->post(route('admin.orders.approve', $pending), ['payment_method' => 'mpesa_manual', 'reference' => 'SLK4H7XYZ2'])->assertRedirect();
    $this->actingAs($this->owner)->post(route('admin.orders.approve', $failed), ['payment_method' => 'bank_transfer'])->assertRedirect();

    expect($pending->fresh())
        ->status->toBe(OrderStatus::Paid)
        ->payment_method->toBe(PaymentMethod::MpesaManual)
        ->payment_reference->toBe('SLK4H7XYZ2')
        ->recorded_by->toBe($this->owner->id)
        ->and($failed->fresh())
        ->status->toBe(OrderStatus::Paid)
        ->payment_method->toBe(PaymentMethod::BankTransfer);

    Event::assertDispatchedTimes(OrderPaid::class, 2);
});

test('paid and cancelled orders cannot be approved again', function () {
    Event::fake([OrderPaid::class]);
    $paid = orderWithBook($this->client, OrderStatus::Paid);
    $cancelled = orderWithBook($this->client, OrderStatus::Cancelled);

    foreach ([$paid, $cancelled] as $order) {
        $this->actingAs($this->owner)->post(route('admin.orders.approve', $order), ['payment_method' => 'cash'])->assertRedirect();
    }

    expect($paid->fresh()->payment_method)->toBe(PaymentMethod::Mpesa)
        ->and($cancelled->fresh()->status)->toBe(OrderStatus::Cancelled);

    Event::assertNotDispatched(OrderPaid::class);
});

test('only pending orders can be cancelled and cancelled books stay locked', function () {
    $pending = orderWithBook($this->client, OrderStatus::Pending);
    $paid = orderWithBook($this->client, OrderStatus::Paid);

    $this->actingAs($this->owner)->post(route('admin.orders.cancel', $pending))->assertRedirect();
    $this->actingAs($this->owner)->post(route('admin.orders.cancel', $paid))->assertRedirect();

    expect($pending->fresh())->status->toBe(OrderStatus::Cancelled)->cancelled_at->not->toBeNull()
        ->and($paid->fresh()->status)->toBe(OrderStatus::Paid)
        ->and(Book::ownedBy($this->client)->count())->toBe(1);
});

test('checking M-Pesa settles a pending order', function () {
    fakeGateway(PaymentResult::paid('QWE123'));
    $order = orderWithBook($this->client, OrderStatus::Pending, ['checkout_request_id' => 'ws_CO_1']);

    $this->actingAs($this->owner)->post(route('admin.orders.check', $order))->assertRedirect();

    expect($order->fresh())->status->toBe(OrderStatus::Paid)->payment_reference->toBe('QWE123');
});

test('the owner can resend a receipt for a paid order only', function () {
    Mail::fake();
    $paid = orderWithBook($this->client, OrderStatus::Paid);
    $pending = orderWithBook($this->client, OrderStatus::Pending);

    $this->actingAs($this->owner)->post(route('admin.orders.resend-receipt', $paid))->assertRedirect();
    $this->actingAs($this->owner)->post(route('admin.orders.resend-receipt', $pending))->assertRedirect();

    Mail::assertQueuedCount(1);
    Mail::assertQueued(OrderReceipt::class, fn ($m) => $m->order->is($paid));
});

test('checkout refuses the manual payment methods', function () {
    $this->actingAs($this->client)->post(route('portal.cart.add', $this->books[0]));

    $this->actingAs($this->client)
        ->post(route('portal.checkout'), ['payment_method' => 'cash', 'phone' => '0712345678'])
        ->assertSessionHasErrors('payment_method');

    expect(Order::count())->toBe(0);
});

test('owner notes never reach the client portal', function () {
    $order = orderWithBook($this->client, OrderStatus::Paid, ['notes' => 'Internal only', 'recorded_by' => $this->owner->id]);

    $this->actingAs($this->client)->get(route('portal.orders.show', $order))
        ->assertInertia(fn ($p) => $p->where('order.notes', null)->where('order.recordedBy', null));

    $this->actingAs($this->owner)->get(route('admin.orders.index'))
        ->assertInertia(fn ($p) => $p->where('orders.0.notes', 'Internal only')->has('manualMethods', 3));
});

test('clients and guests cannot use the order admin', function () {
    $order = orderWithBook($this->client, OrderStatus::Pending);

    $calls = [
        fn ($t) => $t->get(route('admin.orders.create')),
        fn ($t) => $t->post(route('admin.orders.store'), manualPayload(['book_ids' => [$this->books[0]->id]])),
        fn ($t) => $t->post(route('admin.orders.approve', $order), ['payment_method' => 'cash']),
        fn ($t) => $t->post(route('admin.orders.check', $order)),
        fn ($t) => $t->post(route('admin.orders.cancel', $order)),
        fn ($t) => $t->post(route('admin.orders.resend-receipt', $order)),
    ];

    foreach ($calls as $call) {
        $call($this)->assertRedirect(route('login'));
        $call($this->actingAs($this->client))->assertForbidden();
        auth()->logout();
    }

    expect($order->fresh()->status)->toBe(OrderStatus::Pending)->and(Order::count())->toBe(1);
});

test('the new order page renders', function () {
    $this->actingAs($this->owner)->get(route('admin.orders.create'))
        ->assertOk()
        ->assertInertia(fn ($p) => $p->component('admin/orders/create')->has('books', 2)->has('clients', 1)->has('manualMethods', 3));
});
