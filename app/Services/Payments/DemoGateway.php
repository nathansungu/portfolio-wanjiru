<?php

namespace App\Services\Payments;

use App\Models\Order;
use Illuminate\Support\Str;

/** Local testing only (PAYMENT_DRIVER=demo): always succeeds and takes no real payment. */
class DemoGateway implements PaymentGateway
{
    public function initiate(Order $order): PaymentResult
    {
        return PaymentResult::paid('DEMO-'.Str::upper(Str::random(8)));
    }

    public function query(Order $order): PaymentResult
    {
        return PaymentResult::paid($order->payment_reference);
    }
}
