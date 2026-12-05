<?php

namespace App\DTOs\Shop;

use App\Models\Book;
use App\Services\BookCoverStorage;

final readonly class BookData
{
    /**
     * @param  list<string>  $inclusions
     */
    public function __construct(
        public int $id,
        public string $slug,
        public string $title,
        public string $category,
        public string $description,
        public int $priceKes,
        public int $pages,
        public string $coverColor,
        public array $inclusions,
        public bool $published,
        public bool $hasFile,
        public bool $owned = false,
        public bool $inCart = false,
        public ?string $coverUrl = null,
        public ?string $coverSrcSet = null,
    ) {}

    public static function fromModel(Book $b, bool $owned = false, bool $inCart = false): self
    {
        $covers = app(BookCoverStorage::class);

        return new self(
            $b->id, $b->slug, $b->title, $b->category, $b->description, $b->price_kes, $b->pages,
            $b->cover_color, $b->inclusions, $b->is_published, $b->hasFile(), $owned, $inCart,
            $covers->url($b->cover_path), $covers->srcset($b->cover_path),
        );
    }

    /**
     * @param  iterable<Book>  $books
     * @return list<self>
     */
    public static function collect(iterable $books): array
    {
        $out = [];
        foreach ($books as $b) {
            $out[] = self::fromModel($b);
        }

        return $out;
    }
}
