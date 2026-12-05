<?php

namespace App\DTOs;

use App\Support\StructuredData;
use Illuminate\Support\Str;

/**
 * Title, description and share image for one page. Rendered server-side in
 * app.blade.php (link previews on WhatsApp/LinkedIn do not run JavaScript) and
 * kept in sync on client navigation by the React `Seo` component.
 */
final readonly class SeoData
{
    public function __construct(
        public string $title,
        public string $description,
        public ?string $image = null,
        public string $type = 'website',
        public bool $index = true,
        /** @var list<array{0: string, 1: string}> [name, url] after Home */
        public array $breadcrumbs = [],
        /** @var list<array<string, mixed>> extra schema.org nodes */
        public array $schema = [],
    ) {}

    /** Used by pages that set nothing (portal, admin, auth): never indexed. */
    public static function fallback(): self
    {
        return new self(config('app.name'), config('seo.description'), index: false);
    }

    public static function fullTitle(string $title): string
    {
        $site = config('app.name');

        return $title === $site ? $site : "{$title} | {$site}";
    }

    /** @return array{title: string, fullTitle: string, description: string, image: string, url: string, type: string, index: bool, jsonLd: array<string, mixed>|null} */
    public function toArray(): array
    {
        $image = $this->image ?? config('seo.image');

        return [
            'title' => $this->title,
            'fullTitle' => self::fullTitle($this->title),
            'description' => Str::limit(Str::squish(strip_tags($this->description)), 158),
            // Share previews need absolute URLs.
            'image' => Str::startsWith($image, ['http://', 'https://']) ? $image : url($image),
            'url' => url()->current(),
            'type' => $this->type,
            'index' => $this->index,
            'jsonLd' => $this->index ? $this->jsonLd() : null,
        ];
    }

    /** One @graph per page: the business, this page's breadcrumbs and its own nodes. */
    private function jsonLd(): array
    {
        return [
            '@context' => 'https://schema.org',
            '@graph' => array_values(array_filter([
                StructuredData::business(),
                $this->breadcrumbs ? StructuredData::breadcrumbs($this->breadcrumbs) : null,
                ...$this->schema,
            ])),
        ];
    }
}
