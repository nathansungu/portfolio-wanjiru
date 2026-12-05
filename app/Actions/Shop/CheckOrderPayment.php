<?php

namespace App\Actions\Shop;

use App\Enums\PaymentOutcome;
use App\Models\Order;
use App\Services\Payments\PaymentGateway;

class CheckOrderPayment
{
    public function __construct(
        private PaymentGateway $gateway,
        private MarkOrderPaid $markPaid,
        private MarkOrderFailed $markFailed,
    ) {}

    /**
     * Asks the provider about one pending M-Pesa order and settles it if the
     * answer is final. Returns null when the order cannot be queried.
     */
    public function handle(Order $order): ?PaymentOutcome
    {
        if (! $order->canQueryGateway()) {
            return null;
        }

        $result = $this->gateway->query($order);

        match ($result->outcome) {
            PaymentOutcome::Paid => $this->markPaid->handle($order, $result->reference),
            PaymentOutcome::Failed => $this->markFailed->handle($order, $result->message),
            PaymentOutcome::Pending => null,
        };

        return $result->outcome;
    }
}
