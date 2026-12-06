<?php

namespace App\DTOs\Shop;

use App\Enums\UserRole;
use App\Models\User;

/** A client the owner can pick when creating an order, request or appointment by hand. */
final readonly class ClientOptionData
{
    public function __construct(
        public int $id,
        public string $name,
        public string $email,
        /** Normalised 2547XXXXXXXX, for prefilling the M-Pesa number. Owner-only pages. */
        public ?string $phone,
    ) {}

    public static function fromModel(User $u): self
    {
        return new self($u->id, $u->name, $u->email, $u->phone);
    }

    /**
     * Every client, for the owner's client search.
     *
     * @return list<self>
     */
    public static function allClients(): array
    {
        return self::collect(User::where('role', UserRole::Client)->orderBy('name')->get());
    }

    /**
     * @param  iterable<User>  $users
     * @return list<self>
     */
    public static function collect(iterable $users): array
    {
        $out = [];
        foreach ($users as $u) {
            $out[] = self::fromModel($u);
        }

        return $out;
    }
}
