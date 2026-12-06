<?php

namespace App\DTOs\Clients;

use App\Models\User;
use App\Support\KenyanPhone;

/** A row on the owner's Clients page. Load with withCount(['orders', 'serviceRequests', 'appointments']). */
final readonly class ClientData
{
    public function __construct(
        public int $id,
        public string $name,
        public string $email,
        public ?string $phone,
        public string $joined,
        /** false until they set a password from the invite (or verify their email). */
        public bool $active,
        public int $ordersCount,
        public int $requestsCount,
        public int $appointmentsCount,
    ) {}

    public static function fromModel(User $u): self
    {
        return new self(
            id: $u->id,
            name: $u->name,
            email: $u->email,
            phone: $u->phone ? KenyanPhone::display($u->phone) : null,
            joined: $u->created_at->format('j M Y'),
            active: $u->email_verified_at !== null,
            ordersCount: (int) ($u->orders_count ?? 0),
            requestsCount: (int) ($u->service_requests_count ?? 0),
            appointmentsCount: (int) ($u->appointments_count ?? 0),
        );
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
