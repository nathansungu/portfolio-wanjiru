<?php

namespace App\DTOs\Services;

use App\Models\ServiceRequest;

final readonly class ServiceRequestData
{
    public function __construct(
        public int $id,
        public string $serviceName,
        /** null when prices are hidden from clients (ServicePricing). */
        public ?int $priceKes,
        public string $clientName,
        public string $clientEmail,
        public ?string $notes,
        public string $status,
        public string $statusLabel,
        public string $date,
        public bool $addedByOwner,
    ) {}

    public static function fromModel(ServiceRequest $r, bool $withPrice = true): self
    {
        return new self(
            $r->id,
            $r->service_name,
            $withPrice ? $r->price_kes : null,
            $r->user->name,
            $r->user->email,
            $r->notes,
            $r->status->value,
            $r->status->label(),
            $r->created_at->format('j M Y'),
            $r->wasRecordedByOwner(),
        );
    }

    /**
     * @param  iterable<ServiceRequest>  $requests
     * @return list<self>
     */
    public static function collect(iterable $requests, bool $withPrice = true): array
    {
        $out = [];
        foreach ($requests as $r) {
            $out[] = self::fromModel($r, $withPrice);
        }

        return $out;
    }
}
