<?php

namespace App\DTOs\Shop;

use Illuminate\Http\UploadedFile;

final readonly class SaveBookData
{
    /**
     * @param  list<string>  $inclusions
     */
    public function __construct(
        public string $title,
        public string $category,
        public int $priceKes,
        public int $pages,
        public string $description,
        public array $inclusions,
        public bool $published,
        public ?UploadedFile $file,
        public ?UploadedFile $cover = null,
        public bool $removeCover = false,
    ) {}
}
