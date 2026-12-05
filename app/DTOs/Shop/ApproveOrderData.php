<?php

namespace App\DTOs\Shop;

use App\Enums\PaymentMethod;

final readonly class ApproveOrderData
{
    public function __construct(
        public PaymentMethod $method,
        public ?string $reference,
        public ?string $notes,
    ) {}
}
