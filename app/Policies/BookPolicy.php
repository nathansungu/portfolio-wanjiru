<?php

namespace App\Policies;

use App\Models\Book;
use App\Models\User;

class BookPolicy
{
    /** Only someone who has paid for the book (or the owner) may download its file. */
    public function download(User $user, Book $book): bool
    {
        return $user->isOwner() || Book::withTrashed()->ownedBy($user)->whereKey($book->id)->exists();
    }
}
