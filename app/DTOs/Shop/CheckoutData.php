<?php

namespace App\DTOs\Shop;

use App\Enums\PaymentMethod;

final readonly class CheckoutData
{
    public function __construct(
        public PaymentMethod $method,
        public ?string $phone,
    ) {}
}
