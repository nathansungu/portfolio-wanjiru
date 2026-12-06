<?php

namespace App\DTOs\Services;

use App\Models\Service;

/** A service in the owner's "new request" picker (unpublished ones included). */
final readonly class ServiceOptionData
{
    public function __construct(
        public int $id,
        public string $name,
        public int $priceKes,
        public bool $published,
    ) {}

    public static function fromModel(Service $s): self
    {
        return new self($s->id, $s->name, $s->price_kes, $s->is_published);
    }

    /**
     * @param  iterable<Service>  $services
     * @return list<self>
     */
    public static function collect(iterable $services): array
    {
        $out = [];
        foreach ($services as $s) {
            $out[] = self::fromModel($s);
        }

        return $out;
    }
}
