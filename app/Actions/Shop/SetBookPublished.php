<?php

namespace App\Actions\Shop;

use App\Models\Book;

class SetBookPublished
{
    public function handle(Book $book, bool $published): void
    {
        $book->update(['is_published' => $published]);
    }
}
