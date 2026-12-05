<?php

namespace App\DTOs\Shop;

use App\Models\User;

/** A client the owner can pick when creating an order by hand. */
final readonly class ClientOptionData
{
    public function __construct(
        public int $id,
        public string $name,
        public string $email,
    ) {}

    public static function fromModel(User $u): self
    {
        return new self($u->id, $u->name, $u->email);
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
