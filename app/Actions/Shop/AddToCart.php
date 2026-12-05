<?php

namespace App\Actions\Shop;

use App\Enums\AddToCartResult;
use App\Models\Book;
use App\Models\User;
use App\Services\CartService;

class AddToCart
{
    public function __construct(private CartService $cart) {}

    public function handle(User $user, Book $book): AddToCartResult
    {
        if (! $book->is_published) {
            return AddToCartResult::Unavailable;
        }

        if (Book::ownedBy($user)->whereKey($book->id)->exists()) {
            return AddToCartResult::AlreadyOwned;
        }

        if ($this->cart->has($book)) {
            return AddToCartResult::AlreadyInCart;
        }

        $this->cart->add($book);

        return AddToCartResult::Added;
    }
}
