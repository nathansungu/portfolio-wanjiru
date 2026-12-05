<?php

namespace App\Services\Payments;

use App\Enums\PaymentOutcome;

final readonly class PaymentResult
{
    public function __construct(
        public PaymentOutcome $outcome,
        public ?string $reference = null,
        public ?string $message = null,
        public ?string $checkoutRequestId = null,
        public ?string $merchantRequestId = null,
    ) {}

    public static function paid(?string $reference = null): self
    {
        return new self(PaymentOutcome::Paid, $reference);
    }

    public static function pending(string $checkoutRequestId, ?string $merchantRequestId = null): self
    {
        return new self(PaymentOutcome::Pending, null, null, $checkoutRequestId, $merchantRequestId);
    }

    public static function failed(?string $message = null): self
    {
        return new self(PaymentOutcome::Failed, null, $message);
    }
}
