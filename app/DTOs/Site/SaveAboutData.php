<?php

namespace App\DTOs\Site;

use Illuminate\Http\UploadedFile;

final readonly class SaveAboutData
{
    /**
     * @param  list<string>  $credentials
     * @param  list<array{value: string, label: string}>|null  $stats  null keeps the current figures
     */
    public function __construct(
        public string $lead,
        public string $story,
        public array $credentials,
        public ?array $stats,
        public ?UploadedFile $photo,
        public ?UploadedFile $banner = null,
    ) {}
}
