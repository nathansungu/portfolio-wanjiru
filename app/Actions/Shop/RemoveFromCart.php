<?php

namespace App\Actions\Shop;

use App\Models\Book;
use App\Services\CartService;

class RemoveFromCart
{
    public function __construct(private CartService $cart) {}

    public function handle(Book $book): void
    {
        $this->cart->remove($book);
    }
}
