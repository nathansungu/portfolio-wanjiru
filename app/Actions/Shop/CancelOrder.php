<?php

namespace App\Actions\Shop;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class CancelOrder
{
    /**
     * Only a Pending order can be cancelled. If Safaricom later reports that
     * the customer did pay, MarkOrderPaid still settles it: their money was taken.
     */
    public function handle(Order $order, User $owner): bool
    {
        return DB::transaction(function () use ($order, $owner) {
            $locked = Order::lockForUpdate()->find($order->id);

            if (! $locked || $locked->status !== OrderStatus::Pending) {
                return false;
            }

            $locked->update([
                'status' => OrderStatus::Cancelled,
                'cancelled_at' => now(),
                'recorded_by' => $owner->id,
            ]);

            return true;
        });
    }
}
