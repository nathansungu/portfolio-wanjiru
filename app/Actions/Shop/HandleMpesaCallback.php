<?php

namespace App\Actions\Shop;

use App\Enums\OrderStatus;
use App\Models\Order;
use Illuminate\Support\Facades\Log;

class HandleMpesaCallback
{
    public function __construct(private MarkOrderPaid $markPaid, private MarkOrderFailed $markFailed) {}

    /**
     * Daraja does not sign callbacks. We trust one only if the secret path
     * token matched (checked by the caller), the CheckoutRequestID belongs to
     * one of our pending orders, and the paid amount equals the order total.
     *
     * @param  array<string, mixed>  $payload
     */
    public function handle(array $payload): void
    {
        $callback = $payload['Body']['stkCallback'] ?? null;
        $checkoutId = is_array($callback) ? ($callback['CheckoutRequestID'] ?? null) : null;

        if (! $checkoutId) {
            Log::warning('M-Pesa callback without stkCallback', ['payload' => $payload]);

            return;
        }

        $order = Order::where('checkout_request_id', $checkoutId)->first();

        if (! $order) {
            Log::warning('M-Pesa callback for unknown CheckoutRequestID', ['id' => $checkoutId]);

            return;
        }

        if ((string) ($callback['ResultCode'] ?? '') !== '0') {
            $this->markFailed->handle($order, $callback['ResultDesc'] ?? 'The payment was not completed.');

            return;
        }

        $meta = collect($callback['CallbackMetadata']['Item'] ?? [])->pluck('Value', 'Name');

        if ((int) round((float) $meta->get('Amount', 0)) !== $order->total_kes) {
            // Money moved but not for this order's total: do not unlock anything, flag for a human.
            Log::critical('M-Pesa amount mismatch', ['order' => $order->reference, 'paid' => $meta->get('Amount'), 'expected' => $order->total_kes]);
            $order->update(['failure_reason' => 'Amount mismatch: needs manual review.']);

            return;
        }

        if ($order->status !== OrderStatus::Paid) {
            $this->markPaid->handle($order, receipt: (string) $meta->get('MpesaReceiptNumber'));
        }
    }
}
