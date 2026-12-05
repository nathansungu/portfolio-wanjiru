<?php

namespace App\Actions\Shop;

use App\DTOs\Shop\ApproveOrderData;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ApproveOrder
{
    public function __construct(private MarkOrderPaid $markPaid) {}

    /**
     * The owner confirms a payment received outside checkout (e.g. the client
     * sent an M-Pesa code on WhatsApp). Goes through MarkOrderPaid, so books
     * unlock and the receipt is emailed exactly as for a checkout payment.
     * Returns false when the order is not Pending or Failed.
     */
    public function handle(Order $order, ApproveOrderData $data, User $owner): bool
    {
        $claimed = DB::transaction(function () use ($order, $data, $owner) {
            $locked = Order::lockForUpdate()->find($order->id);

            if (! $locked || ! in_array($locked->status, [OrderStatus::Pending, OrderStatus::Failed], true)) {
                return false;
            }

            $locked->update([
                'payment_method' => $data->method,
                'recorded_by' => $owner->id,
                'notes' => $data->notes ?? $locked->notes,
            ]);

            return true;
        });

        return $claimed && $this->markPaid->handle($order, reference: $data->reference);
    }
}
