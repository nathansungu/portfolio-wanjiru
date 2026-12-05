<?php

namespace App\Actions\Shop;

use App\DTOs\Shop\SaveBookData;
use App\Models\Book;
use App\Services\BookCoverStorage;
use App\Services\BookStorage;
use App\Services\UniqueSlug;

class SaveBook
{
    private const COVERS = ['#1F2A37', '#374A5E', '#047857', '#334155'];

    public function __construct(
        private BookStorage $storage,
        private BookCoverStorage $covers,
        private UniqueSlug $slugs,
    ) {}

    /**
     * Creates or updates a book. The slug and cover colour are set once at creation.
     * Uploading a new PDF or cover replaces (and deletes) the old one. Removing
     * the cover falls back to the drawn cover in cover_color.
     */
    public function handle(SaveBookData $data, ?Book $book = null): Book
    {
        $book ??= new Book;

        $book->fill([
            'title' => $data->title,
            'category' => $data->category,
            'price_kes' => $data->priceKes,
            'pages' => $data->pages,
            'description' => $data->description,
            'inclusions' => $data->inclusions,
            'is_published' => $data->published,
        ]);

        if (! $book->exists) {
            $book->slug = $this->slugs->for($data->title, Book::class, 'book');
            $book->cover_color = self::COVERS[Book::count() % count(self::COVERS)];
        }

        if ($data->file) {
            $this->storage->delete($book->file_path);
            $book->file_path = $this->storage->store($data->file);
        }

        if ($data->cover) {
            $old = $book->cover_path;
            $book->cover_path = $this->covers->store($data->cover);
            $this->covers->delete($old);
        } elseif ($data->removeCover && $book->cover_path) {
            $this->covers->delete($book->cover_path);
            $book->cover_path = null;
        }

        $book->save();

        return $book;
    }
}
