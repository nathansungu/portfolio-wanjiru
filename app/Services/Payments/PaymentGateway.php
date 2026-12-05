<?php

namespace App\Services\Payments;

use App\Models\Order;

/**
 * Seam for payment providers. `initiate` starts a payment (for M-Pesa this
 * prompts the customer's phone and returns Pending); `query` asks the provider
 * for the current state of a previously initiated payment.
 */
interface PaymentGateway
{
    public function initiate(Order $order): PaymentResult;

    public function query(Order $order): PaymentResult;
}
