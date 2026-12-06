<?php

namespace App\Support;

use App\Models\Book;
use App\Models\Post;
use App\Models\Service;
use App\Services\BookCoverStorage;
use App\Services\PostCoverStorage;
use App\Services\PublicContact;

/**
 * schema.org JSON-LD nodes for Google rich results. The business node is on every
 * indexable page; pages add their own (article, product, service) through SeoData.
 */
final class StructuredData
{
    /** @return array<string, mixed> */
    public static function business(): array
    {
        $b = config('seo.business');
        $contact = app(PublicContact::class)->get();

        return array_filter([
            '@type' => 'AccountingService',
            '@id' => url('/').'/#business',
            'name' => config('app.name'),
            'url' => url('/'),
            'image' => url(config('seo.image')),
            'description' => config('seo.description'),
            'telephone' => $contact ? '+'.ltrim(substr($contact['phoneHref'], 4), '+') : null,
            'email' => $b['email'] ?? null,
            'priceRange' => 'KES',
            'areaServed' => ['@type' => 'Country', 'name' => 'Kenya'],
            'address' => [
                '@type' => 'PostalAddress',
                'streetAddress' => $b['street'],
                'addressLocality' => $b['locality'],
                'addressRegion' => $b['region'],
                'addressCountry' => 'KE',
            ],
            'openingHoursSpecification' => [[
                '@type' => 'OpeningHoursSpecification',
                'dayOfWeek' => ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'],
                'opens' => $b['opens'],
                'closes' => $b['closes'],
            ]],
            'founder' => ['@id' => url('/about').'#person'],
        ]);
    }

    /** @return array<string, mixed> */
    public static function person(?string $photoUrl, array $credentials): array
    {
        return array_filter([
            '@type' => 'Person',
            '@id' => url('/about').'#person',
            'name' => 'Wanjiru Kamau',
            'jobTitle' => 'Certified Public Accountant (CPA K), auditor and financial advisor',
            'url' => url('/about'),
            'image' => $photoUrl ? url($photoUrl) : null,
            'worksFor' => ['@id' => url('/').'/#business'],
            'memberOf' => ['@type' => 'Organization', 'name' => 'Institute of Certified Public Accountants of Kenya (ICPAK)'],
            'hasCredential' => array_map(fn (string $c) => ['@type' => 'EducationalOccupationalCredential', 'name' => $c], $credentials),
        ]);
    }

    /** @return array<string, mixed> */
    public static function article(Post $post): array
    {
        return [
            '@type' => 'Article',
            'headline' => $post->title,
            'description' => $post->excerpt(),
            'datePublished' => $post->published_at?->toAtomString(),
            'dateModified' => $post->updated_at->toAtomString(),
            'author' => ['@id' => url('/about').'#person'],
            'publisher' => ['@id' => url('/').'/#business'],
            'mainEntityOfPage' => route('blog.show', $post),
            'image' => url(app(PostCoverStorage::class)->url($post->cover_path) ?? config('seo.image')),
        ];
    }

    /** @return array<string, mixed> */
    public static function product(Book $book): array
    {
        $cover = app(BookCoverStorage::class)->url($book->cover_path);

        return [
            '@type' => 'Product',
            'name' => $book->title,
            'description' => $book->description,
            'category' => $book->category,
            'image' => url($cover ?? config('seo.image')),
            'brand' => ['@id' => url('/').'/#business'],
            'offers' => [
                '@type' => 'Offer',
                'price' => $book->price_kes,
                'priceCurrency' => 'KES',
                'availability' => 'https://schema.org/InStock',
                'url' => route('shop.show', $book),
            ],
        ];
    }

    /** @return array<string, mixed> */
    public static function service(Service $service, bool $withPrice = true): array
    {
        return [
            '@type' => 'Service',
            'name' => $service->name,
            'description' => $service->description,
            'provider' => ['@id' => url('/').'/#business'],
            'areaServed' => ['@type' => 'Country', 'name' => 'Kenya'],
        ] + ($withPrice ? ['offers' => ['@type' => 'Offer', 'price' => $service->price_kes, 'priceCurrency' => 'KES']] : []);
    }

    /**
     * @param  list<array{0: string, 1: string}>  $trail  [name, url] after Home
     * @return array<string, mixed>
     */
    public static function breadcrumbs(array $trail): array
    {
        $items = [['Home', url('/')], ...$trail];

        return [
            '@type' => 'BreadcrumbList',
            'itemListElement' => array_map(fn (array $c, int $i) => [
                '@type' => 'ListItem',
                'position' => $i + 1,
                'name' => $c[0],
                'item' => $c[1],
            ], $items, array_keys($items)),
        ];
    }
}
