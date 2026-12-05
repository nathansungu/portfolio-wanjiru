<?php

namespace App\Actions\Shop;

use App\DTOs\Shop\CheckoutData;
use App\Enums\OrderStatus;
use App\Models\Book;
use App\Models\Order;
use App\Models\User;
use App\Services\CartService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class Checkout
{
    /** A second click inside this window reuses the in-flight prompt instead of charging twice. */
    private const REUSE_SECONDS = 90;

    public function __construct(
        private CartService $cart,
        private StartOrderPayment $startPayment,
    ) {}

    /**
     * Turns the user's cart into an order and starts the payment. Prices come
     * from the database now, never from the client. For M-Pesa the order stays
     * Pending until Safaricom confirms (callback or reconcile command).
     *
     * @throws ValidationException when the cart is empty or the payment cannot be started
     */
    public function handle(User $user, CheckoutData $data): Order
    {
        $books = $this->cart->books($user);

        if ($books->isEmpty()) {
            throw ValidationException::withMessages(['cart' => 'Your cart is empty.']);
        }

        $inFlight = Order::where('user_id', $user->id)
            ->where('status', OrderStatus::Pending)
            ->whereNotNull('checkout_request_id')
            ->where('created_at', '>=', now()->subSeconds(self::REUSE_SECONDS))
            ->latest('id')
            ->first();

        if ($inFlight) {
            return $inFlight;
        }

        $order = DB::transaction(function () use ($user, $data, $books) {
            $order = Order::create([
                'reference' => Order::newReference(),
                'user_id' => $user->id,
                'total_kes' => (int) $books->sum('price_kes'),
                'payment_method' => $data->method,
                'phone' => $data->phone,
                'status' => OrderStatus::Pending,
            ]);

            $books->each(fn (Book $b) => $order->items()->create([
                'book_id' => $b->id,
                'title' => $b->title,
                'price_kes' => $b->price_kes,
            ]));

            return $order;
        });

        return $this->startPayment->handle($order);
    }
}
