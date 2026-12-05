<?php

namespace App\Actions\Shop;

use App\DTOs\Shop\ShopFilterData;
use App\Models\Book;
use Illuminate\Database\Eloquent\Collection;

class SearchBooks
{
    /** @return Collection<int, Book> published books matching the filter */
    public function handle(ShopFilterData $filter): Collection
    {
        return Book::published()
            ->when($filter->category !== 'All', fn ($q) => $q->where('category', $filter->category))
            ->when($filter->query !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('title', 'like', "%{$filter->query}%")
                ->orWhere('description', 'like', "%{$filter->query}%")
                ->orWhere('category', 'like', "%{$filter->query}%")))
            ->when($filter->sort === 'price_asc', fn ($q) => $q->orderBy('price_kes'))
            ->when($filter->sort === 'price_desc', fn ($q) => $q->orderByDesc('price_kes'))
            ->when($filter->sort === 'new', fn ($q) => $q->latest('id'))
            ->get();
    }
}
