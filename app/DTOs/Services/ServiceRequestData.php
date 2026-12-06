<?php

namespace App\DTOs\Services;

use App\Models\ServiceRequest;

final readonly class ServiceRequestData
{
    public function __construct(
        public int $id,
        public string $serviceName,
        public int $priceKes,
        public string $clientName,
        public string $clientEmail,
        public ?string $notes,
        public string $status,
        public string $statusLabel,
        public string $date,
        public bool $addedByOwner,
    ) {}

    public static function fromModel(ServiceRequest $r): self
    {
        return new self(
            $r->id,
            $r->service_name,
            $r->price_kes,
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
    public static function collect(iterable $requests): array
    {
        $out = [];
        foreach ($requests as $r) {
            $out[] = self::fromModel($r);
        }

        return $out;
    }
}
