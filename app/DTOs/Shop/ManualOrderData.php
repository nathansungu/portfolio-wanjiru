<?php

namespace App\DTOs\Shop;

use App\Enums\PaymentMethod;

final readonly class ManualOrderData
{
    /**
     * @param  list<int>  $bookIds
     * @param  bool  $alreadyPaid  true: record an offline payment now; false: send an M-Pesa prompt to $phone
     */
    public function __construct(
        public string $name,
        public string $email,
        public ?string $phone,
        public array $bookIds,
        public bool $alreadyPaid,
        public PaymentMethod $method,
        public ?string $reference,
        public ?string $notes,
    ) {}
}
