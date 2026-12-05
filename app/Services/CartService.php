<?php

namespace App\Services;

use App\Models\Book;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Session-backed shopping cart holding book ids. It only ever resolves to
 * books that are still published and not already owned by the user, so a
 * stale cart can never be checked out.
 */
class CartService
{
    private const KEY = 'cart.book_ids';

    /** @return list<int> */
    public function ids(): array
    {
        return array_values(array_unique(array_map('intval', session(self::KEY, []))));
    }

    public function has(Book $book): bool
    {
        return in_array($book->id, $this->ids(), true);
    }

    public function add(Book $book): void
    {
        session([self::KEY => [...$this->ids(), $book->id]]);
    }

    public function remove(Book $book): void
    {
        session([self::KEY => array_values(array_filter($this->ids(), fn (int $id) => $id !== $book->id))]);
    }

    public function clear(): void
    {
        session()->forget(self::KEY);
    }

    /**
     * Purchasable books currently in the cart, in the order they were added.
     *
     * @return Collection<int, Book>
     */
    public function books(User $user): Collection
    {
        $ids = $this->ids();

        if ($ids === []) {
            return collect();
        }

        $owned = Book::ownedBy($user)->whereIn('id', $ids)->pluck('id')->all();

        return Book::published()
            ->whereIn('id', array_diff($ids, $owned))
            ->get()
            ->sortBy(fn (Book $b) => array_search($b->id, $ids, true))
            ->values();
    }

    public function count(?User $user): int
    {
        return $user ? $this->books($user)->count() : 0;
    }
}
