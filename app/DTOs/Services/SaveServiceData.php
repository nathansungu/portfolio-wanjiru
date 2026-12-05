<?php

namespace App\DTOs\Services;

final readonly class SaveServiceData
{
    /**
     * @param  list<string>  $inclusions
     */
    public function __construct(
        public string $name,
        public string $description,
        public int $priceKes,
        public string $turnaround,
        public array $inclusions,
        public bool $published,
    ) {}
}
