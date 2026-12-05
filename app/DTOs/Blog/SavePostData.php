<?php

namespace App\DTOs\Blog;

use Illuminate\Http\UploadedFile;

final readonly class SavePostData
{
    public function __construct(
        public string $title,
        public string $category,
        public string $body,
        public bool $publish,
        public ?UploadedFile $cover = null,
        public bool $removeCover = false,
    ) {}
}
