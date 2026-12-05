<?php

namespace App\Actions\Shop;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentOutcome;
use App\Models\Order;

class ReconcilePendingOrders
{
    public function __construct(
        private CheckOrderPayment $check,
        private MarkOrderFailed $markFailed,
    ) {}

    /** Safety net for lost callbacks: asks Daraja about old pending orders. Returns how many it settled. */
    public function handle(): int
    {
        $timeout = (int) config('mpesa.pending_timeout_minutes', 10);
        $settled = 0;

        Order::where('status', OrderStatus::Pending)
            ->where('payment_method', PaymentMethod::Mpesa)
            ->where('created_at', '<=', now()->subMinute())
            ->each(function (Order $order) use ($timeout, &$settled) {
                if (! $order->checkout_request_id) {
                    $settled += (int) $this->markFailed->handle($order, 'The payment prompt was never sent.');

                    return;
                }

                $outcome = $this->check->handle($order);

                $settled += (int) match ($outcome) {
                    PaymentOutcome::Paid, PaymentOutcome::Failed => true,
                    default => $order->created_at->lte(now()->subMinutes($timeout))
                        && $this->markFailed->handle($order, 'No response from M-Pesa. If you paid, contact us with your receipt.'),
                };
            });

        return $settled;
    }
}
