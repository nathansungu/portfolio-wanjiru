<?php

namespace App\Actions\Shop;

use App\Models\Book;

class DeleteBook
{
    /** Soft delete: hidden from the shop and carts; buyers keep their copy and the PDF is kept for them. */
    public function handle(Book $book): void
    {
        $book->delete();
    }
}
