<?php

namespace App\Actions\Shop;

use App\Enums\OrderStatus;
use App\Models\Order;
use Illuminate\Support\Facades\DB;

class MarkOrderFailed
{
    /** Only a still-pending order can fail; a paid order is never downgraded. */
    public function handle(Order $order, ?string $reason = null): bool
    {
        return DB::transaction(function () use ($order, $reason) {
            $locked = Order::lockForUpdate()->find($order->id);

            if (! $locked || $locked->status !== OrderStatus::Pending) {
                return false;
            }

            $locked->update(['status' => OrderStatus::Failed, 'failure_reason' => $reason]);

            return true;
        });
    }
}
