<?php

namespace App\DTOs\Clients;

/** The owner adding a client account by hand (Clients page or "Add new user"). */
final readonly class NewClientData
{
    public function __construct(
        public string $name,
        public string $email,
        public ?string $phone,
    ) {}
}
