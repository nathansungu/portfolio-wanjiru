<?php

namespace App\DTOs\Shop;

use App\Models\Order;

final readonly class OrderData
{
    /**
     * @param  list<array{title: string, priceKes: int}>  $items
     */
    public function __construct(
        public int $id,
        public string $reference,
        public int $totalKes,
        public string $method,
        public string $status,
        public string $statusLabel,
        public string $date,
        public array $items,
        public string $customerName,
        public string $customerEmail,
        public ?string $phone = null,
        public ?string $failureReason = null,
        public ?string $receipt = null,
        public ?string $paymentReference = null,
        public ?string $notes = null,
        public ?string $recordedBy = null,
        public bool $canCheckPayment = false,
    ) {}

    /** $forOwner adds internal fields (notes, who recorded it) that clients must never see. */
    public static function fromModel(Order $o, bool $forOwner = false): self
    {
        return new self(
            $o->id,
            $o->reference,
            $o->total_kes,
            $o->payment_method->label(),
            $o->status->value,
            $o->status->label(),
            $o->created_at->format('j M Y, H:i'),
            $o->items->map(fn ($i) => ['title' => $i->title, 'priceKes' => $i->price_kes])->all(),
            $o->user->name,
            $o->user->email,
            $o->phone,
            $o->failure_reason,
            $o->mpesa_receipt,
            $o->payment_reference,
            $forOwner ? $o->notes : null,
            $forOwner && $o->recorded_by ? $o->recorder?->name : null,
            $forOwner && $o->canQueryGateway(),
        );
    }

    /**
     * @param  iterable<Order>  $orders
     * @return list<self>
     */
    public static function collect(iterable $orders, bool $forOwner = false): array
    {
        $out = [];
        foreach ($orders as $o) {
            $out[] = self::fromModel($o, $forOwner);
        }

        return $out;
    }
}
