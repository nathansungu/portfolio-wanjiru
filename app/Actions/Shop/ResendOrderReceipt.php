<?php

namespace App\Actions\Shop;

use App\Enums\OrderStatus;
use App\Mail\OrderReceipt;
use App\Models\Order;
use Illuminate\Support\Facades\Mail;

class ResendOrderReceipt
{
    /** Returns false for an order that is not paid (there is no receipt yet). */
    public function handle(Order $order): bool
    {
        if ($order->status !== OrderStatus::Paid) {
            return false;
        }

        Mail::to($order->user)->queue(new OrderReceipt($order));

        return true;
    }
}
