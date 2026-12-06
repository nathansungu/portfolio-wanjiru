<?php

namespace App\DTOs\Site;

use App\Services\BannerPhotoStorage;
use App\Services\ProfilePhotoStorage;
use App\Services\SiteSettings;

final readonly class AboutData
{
    /**
     * @param  list<string>  $story  paragraphs
     * @param  list<string>  $credentials
     * @param  list<array{value: string, label: string}>  $stats
     * @param  list<array{year: string, title: string, text: string}>  $journey
     * @param  list<array{title: string, text: string}>  $principles
     */
    public function __construct(
        public string $lead,
        public array $story,
        public array $credentials,
        public array $stats,
        public array $journey,
        public array $principles,
        public ?string $photoUrl,
        public ?string $photoSrcSet = null,
        public ?string $bannerUrl = null,
        public ?string $bannerSrcSet = null,
    ) {}

    /** Owner-edited values from the database, falling back to config/about.php. */
    public static function current(): self
    {
        $settings = app(SiteSettings::class);

        $credentials = $settings->get('about.credentials');
        $stats = $settings->get('about.stats');

        return new self(
            lead: $settings->get('about.lead', config('about.lead')),
            story: self::paragraphs($settings->get('about.story', config('about.story'))),
            credentials: $credentials !== null
                ? (json_decode($credentials, true) ?: config('about.credentials'))
                : config('about.credentials'),
            stats: $stats !== null
                ? (json_decode($stats, true) ?: config('about.stats'))
                : config('about.stats'),
            journey: config('about.journey'),
            principles: config('about.principles'),
            photoUrl: app(ProfilePhotoStorage::class)->url($settings->get('profile.photo')),
            photoSrcSet: app(ProfilePhotoStorage::class)->srcset($settings->get('profile.photo')),
            bannerUrl: app(BannerPhotoStorage::class)->url($settings->get('home.banner')),
            bannerSrcSet: app(BannerPhotoStorage::class)->srcset($settings->get('home.banner')),
        );
    }

    /**
     * @return list<string>
     */
    public static function paragraphs(string $text): array
    {
        return preg_split('/\n\s*\n/', trim($text)) ?: [];
    }
}
