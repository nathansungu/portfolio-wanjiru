<?php

namespace App\Actions\Shop;

use App\Enums\PaymentOutcome;
use App\Models\Order;
use App\Services\Payments\PaymentGateway;
use Illuminate\Validation\ValidationException;

class StartOrderPayment
{
    public function __construct(
        private PaymentGateway $gateway,
        private MarkOrderPaid $markPaid,
        private MarkOrderFailed $markFailed,
    ) {}

    /**
     * Sends the payment prompt for a new pending order. For M-Pesa the order
     * stays Pending until Safaricom confirms (callback or reconcile command).
     *
     * @throws ValidationException (on `phone`) when the prompt cannot be sent; the order is marked Failed
     */
    public function handle(Order $order): Order
    {
        $result = $this->gateway->initiate($order);

        switch ($result->outcome) {
            case PaymentOutcome::Failed:
                $this->markFailed->handle($order, $result->message);

                throw ValidationException::withMessages(['phone' => $result->message ?? 'The payment did not go through. Please try again.']);
            case PaymentOutcome::Pending:
                $order->update([
                    'checkout_request_id' => $result->checkoutRequestId,
                    'merchant_request_id' => $result->merchantRequestId,
                ]);
                break;

            case PaymentOutcome::Paid:
                $this->markPaid->handle($order, reference: $result->reference);
                break;
        }

        return $order->refresh();
    }
}
