<?php

namespace App\DTOs\Services;

use App\Enums\RequestStatus;

/** The owner opening a service request for an existing client. */
final readonly class RequestForClientData
{
    public function __construct(
        public int $userId,
        public int $serviceId,
        public RequestStatus $status,
        public ?string $notes,
    ) {}
}
