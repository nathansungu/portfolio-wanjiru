<?php

namespace App\DTOs\Services;

use App\Models\Service;

final readonly class ServiceData
{
    /**
     * @param  list<string>  $inclusions
     */
    public function __construct(
        public int $id,
        public string $slug,
        public string $name,
        public string $description,
        public int $priceKes,
        public string $turnaround,
        public array $inclusions,
        public bool $published,
    ) {}

    public static function fromModel(Service $s): self
    {
        return new self($s->id, $s->slug, $s->name, $s->description, $s->price_kes, $s->turnaround, $s->inclusions, $s->is_published);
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
