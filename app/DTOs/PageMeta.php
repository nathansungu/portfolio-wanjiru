<?php

namespace App\DTOs;

use Illuminate\Pagination\LengthAwarePaginator;

/** Pagination details for the React `Pagination` component. */
final readonly class PageMeta
{
    public function __construct(
        public int $currentPage,
        public int $lastPage,
        public int $total,
        public ?string $prevUrl,
        public ?string $nextUrl,
    ) {}

    /** @param  LengthAwarePaginator<int, mixed>  $p */
    public static function from(LengthAwarePaginator $p): self
    {
        return new self($p->currentPage(), $p->lastPage(), $p->total(), $p->previousPageUrl(), $p->nextPageUrl());
    }
}
