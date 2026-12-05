<?php

use App\Enums\OrderStatus;
use App\Events\OrderPaid;
use App\Models\Book;
use App\Models\Order;
use App\Models\User;
use App\Services\Payments\DemoGateway;
use App\Services\Payments\MpesaGateway;
use App\Services\Payments\PaymentGateway;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpKernel\Exception\HttpException;

const CALLBACK_TOKEN = 'secret-callback-token';

beforeEach(function () {
    Cache::flush();
    config([
        'mpesa.driver' => 'mpesa', 'mpesa.env' => 'sandbox', 'mpesa.consumer_key' => 'key', 'mpesa.consumer_secret' => 'secret',
        'mpesa.shortcode' => '174379', 'mpesa.passkey' => 'passkey', 'mpesa.callback_token' => CALLBACK_TOKEN,
        'mpesa.callback_base' => 'https://shop.example.test', 'app.url' => 'https://shop.example.test',
    ]);
    $this->client = User::factory()->create();
    $this->book = Book::factory()->create(['price_kes' => 1500]);
});

function fakeDaraja(array $stk = []): void
{
    Http::fake([
        '*/oauth/v1/generate*' => Http::response(['access_token' => 'tok']),
        '*/mpesa/stkpush/v1/processrequest' => Http::response($stk ?: ['ResponseCode' => '0', 'CheckoutRequestID' => 'ws_CO_123', 'MerchantRequestID' => 'mr_1', 'CustomerMessage' => 'ok']),
        '*/mpesa/stkpushquery/v1/query' => Http::response(['ResultCode' => '0', 'ResultDesc' => 'ok']),
    ]);
}

function startCheckout($test, string $phone = '0712 345 678')
{
    $test->actingAs($test->client)->post(route('portal.cart.add', $test->book));

    return $test->actingAs($test->client)->post(route('portal.checkout'), ['payment_method' => 'mpesa', 'phone' => $phone]);
}

function pendingOrder(User $user, array $o = []): Order
{
    $order = Order::factory()->for($user)->status(OrderStatus::Pending)->create(array_merge(['total_kes' => 1500, 'checkout_request_id' => 'ws_CO_123', 'phone' => '0712345678'], $o));
    $order->items()->create(['book_id' => Book::factory()->create(['price_kes' => 1500])->id, 'title' => 'T', 'price_kes' => 1500]);

    return $order;
}

function callbackBody(array $o = []): array
{
    return ['Body' => ['stkCallback' => array_merge([
        'MerchantRequestID' => 'mr_1', 'CheckoutRequestID' => 'ws_CO_123', 'ResultCode' => 0, 'ResultDesc' => 'Success.',
        'CallbackMetadata' => ['Item' => [['Name' => 'Amount', 'Value' => 1500], ['Name' => 'MpesaReceiptNumber', 'Value' => 'RKT1ABC23'], ['Name' => 'PhoneNumber', 'Value' => 254712345678]]],
    ], $o)]];
}

test('checkout sends an STK push to the customer and leaves the order pending', function () {
    fakeDaraja();

    startCheckout($this)->assertSessionHasNoErrors();

    $order = Order::sole();
    expect($order->status)->toBe(OrderStatus::Pending)->and($order->checkout_request_id)->toBe('ws_CO_123')
        ->and(Book::ownedBy($this->client)->count())->toBe(0);

    Http::assertSent(function (Request $r) use ($order) {
        if (! str_ends_with($r->url(), '/mpesa/stkpush/v1/processrequest')) {
            return false;
        }
        $d = $r->data();

        return $r->hasHeader('Authorization', 'Bearer tok')
            && $d['Amount'] === 1500 && $d['PartyA'] === '254712345678' && $d['PhoneNumber'] === '254712345678'
            && $d['BusinessShortCode'] === '174379' && $d['AccountReference'] === $order->reference
            && $d['CallBackURL'] === 'https://shop.example.test/mpesa/callback/'.CALLBACK_TOKEN
            && $d['Password'] === base64_encode('174379passkey'.$d['Timestamp']);
    });
});

test('daraja is called on the sandbox host', function () {
    fakeDaraja();
    startCheckout($this);

    Http::assertSent(fn (Request $r) => str_starts_with($r->url(), 'https://sandbox.safaricom.co.ke/'));
});

test('a rejected push fails the order and tells the customer', function () {
    fakeDaraja(['errorMessage' => 'Bad Request - Invalid PhoneNumber']);

    startCheckout($this)->assertSessionHasErrors('phone');

    expect(Order::sole()->status)->toBe(OrderStatus::Failed);
});

test('missing configuration fails safely instead of crashing', function () {
    config(['mpesa.passkey' => null]);
    fakeDaraja();

    startCheckout($this)->assertSessionHasErrors('phone');

    expect(Order::sole()->status)->toBe(OrderStatus::Failed);
});

test('a double click reuses the in-flight prompt instead of charging twice', function () {
    fakeDaraja();
    startCheckout($this);
    $this->actingAs($this->client)->post(route('portal.checkout'), ['payment_method' => 'mpesa', 'phone' => '0712345678']);

    expect(Order::count())->toBe(1);
    Http::assertSentCount(2); // token + one push
});

test('a successful callback marks the order paid once and unlocks the book', function () {
    Event::fake([OrderPaid::class]);
    $order = pendingOrder($this->client);

    $this->postJson(route('mpesa.callback', CALLBACK_TOKEN), callbackBody())->assertOk()->assertJson(['ResultCode' => 0]);
    $this->postJson(route('mpesa.callback', CALLBACK_TOKEN), callbackBody())->assertOk();

    expect($order->fresh())->status->toBe(OrderStatus::Paid)->mpesa_receipt->toBe('RKT1ABC23')->paid_at->not->toBeNull();
    Event::assertDispatchedTimes(OrderPaid::class, 1);
});

test('the callback needs the secret token', function () {
    $order = pendingOrder($this->client);

    $this->postJson(route('mpesa.callback', 'wrong'), callbackBody())->assertNotFound();
    config(['mpesa.callback_token' => '']);
    $this->postJson(route('mpesa.callback', 'anything'), callbackBody())->assertNotFound();

    expect($order->fresh()->status)->toBe(OrderStatus::Pending);
});

test('a failed or cancelled prompt fails the order', function () {
    $order = pendingOrder($this->client);

    $this->postJson(route('mpesa.callback', CALLBACK_TOKEN), callbackBody(['ResultCode' => 1032, 'ResultDesc' => 'Request cancelled by user', 'CallbackMetadata' => null]))->assertOk();

    expect($order->fresh())->status->toBe(OrderStatus::Failed)->failure_reason->toBe('Request cancelled by user');
});

test('an amount mismatch never unlocks the books', function () {
    $order = pendingOrder($this->client);
    $body = callbackBody();
    $body['Body']['stkCallback']['CallbackMetadata']['Item'][0]['Value'] = 1;

    $this->postJson(route('mpesa.callback', CALLBACK_TOKEN), $body)->assertOk();

    expect($order->fresh())->status->toBe(OrderStatus::Pending)->failure_reason->toContain('manual review');
});

test('unknown or malformed callbacks are acknowledged and ignored', function () {
    $this->postJson(route('mpesa.callback', CALLBACK_TOKEN), callbackBody(['CheckoutRequestID' => 'nope']))->assertOk();
    $this->postJson(route('mpesa.callback', CALLBACK_TOKEN), ['junk' => true])->assertOk();

    expect(Order::count())->toBe(0);
});

test('a late success still pays an order that timed out, and a paid order is never downgraded', function () {
    $late = pendingOrder($this->client, ['status' => OrderStatus::Failed, 'failure_reason' => 'No response']);
    $this->postJson(route('mpesa.callback', CALLBACK_TOKEN), callbackBody())->assertOk();
    expect($late->fresh()->status)->toBe(OrderStatus::Paid);

    $this->postJson(route('mpesa.callback', CALLBACK_TOKEN), callbackBody(['ResultCode' => 1, 'ResultDesc' => 'x']))->assertOk();
    expect($late->fresh()->status)->toBe(OrderStatus::Paid);
});

test('reconcile settles lost callbacks by querying daraja', function () {
    fakeDaraja();
    $order = pendingOrder($this->client);
    $order->forceFill(['created_at' => now()->subMinutes(3)])->save();

    $this->artisan('orders:reconcile')->assertSuccessful();

    expect($order->fresh()->status)->toBe(OrderStatus::Paid);
});

test('reconcile gives up on prompts nobody answered, but not on young ones', function () {
    Http::fake([
        '*/oauth/v1/generate*' => Http::response(['access_token' => 'tok']),
        '*/mpesa/stkpushquery/v1/query' => Http::response(['errorCode' => '500.001.1001', 'errorMessage' => 'processing'], 500),
    ]);
    $young = pendingOrder($this->client, ['checkout_request_id' => 'young']);
    $young->forceFill(['created_at' => now()->subMinutes(2)])->save();
    $old = pendingOrder($this->client, ['checkout_request_id' => 'old']);
    $old->forceFill(['created_at' => now()->subMinutes(30)])->save();

    $this->artisan('orders:reconcile')->assertSuccessful();

    expect($young->fresh()->status)->toBe(OrderStatus::Pending)->and($old->fresh()->status)->toBe(OrderStatus::Failed);
});

test('the order page exposes the pending state for polling', function () {
    $order = pendingOrder($this->client);

    $this->actingAs($this->client)->get(route('portal.orders.show', $order))->assertInertia(fn ($p) => $p
        ->where('order.status', 'pending')->where('order.phone', '0712345678'));
});

test('phone numbers are normalised to the daraja format', function (string $in) {
    expect(MpesaGateway::msisdn($in))->toBe('254712345678');
})->with(['0712345678', '+254712345678', '254712345678', '0712 345 678']);

test('the demo gateway is refused in production', function () {
    config(['mpesa.driver' => 'demo']);
    expect(app(PaymentGateway::class))->toBeInstanceOf(DemoGateway::class);

    app()->detectEnvironment(fn () => 'production');

    expect(fn () => app(PaymentGateway::class))->toThrow(HttpException::class);
});
