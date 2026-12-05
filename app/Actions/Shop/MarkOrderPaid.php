<?php

namespace App\Actions\Shop;

use App\Enums\OrderStatus;
use App\Events\OrderPaid;
use App\Models\Order;
use Illuminate\Support\Facades\DB;

class MarkOrderPaid
{
    /**
     * Idempotent: a repeated callback or a reconcile run after the callback is a no-op.
     * A success report also wins over an earlier timeout-failure (the customer did pay).
     */
    public function handle(Order $order, ?string $receipt = null, ?string $reference = null): bool
    {
        $paid = DB::transaction(function () use ($order, $receipt, $reference) {
            $locked = Order::lockForUpdate()->find($order->id);

            if (! $locked || $locked->status === OrderStatus::Paid) {
                return false;
            }

            $locked->update([
                'status' => OrderStatus::Paid,
                'paid_at' => now(),
                'mpesa_receipt' => $receipt ?? $locked->mpesa_receipt,
                'payment_reference' => $reference ?? $receipt ?? $locked->payment_reference,
                'failure_reason' => null,
            ]);

            return true;
        });

        if ($paid) {
            $order->refresh();
            OrderPaid::dispatch($order);
        }

        return $paid;
    }
}
