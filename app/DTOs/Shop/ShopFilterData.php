<?php

namespace App\DTOs\Shop;

final readonly class ShopFilterData
{
    public function __construct(
        public string $query,
        public string $category,
        public string $sort,
    ) {}
}
