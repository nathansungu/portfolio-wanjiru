<?php

namespace App\DTOs\Clients;

use App\Models\User;

final readonly class ClientResult
{
    public function __construct(
        public User $user,
        public bool $created,
    ) {}
}
