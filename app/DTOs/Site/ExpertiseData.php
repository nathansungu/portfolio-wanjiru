<?php

namespace App\DTOs\Site;

final readonly class ExpertiseData
{
    /**
     * @param  list<string>  $experience
     * @param  list<string>  $skills
     * @param  list<string>  $offer
     */
    public function __construct(
        public string $slug,
        public string $title,
        public string $summary,
        public string $years,
        public array $experience,
        public array $skills,
        public array $offer,
    ) {}

    /**
     * @param  array<string, mixed>  $item
     */
    public static function fromConfig(string $slug, array $item): self
    {
        return new self(
            slug: $slug,
            title: $item['title'],
            summary: $item['summary'],
            years: $item['years'],
            experience: $item['experience'],
            skills: $item['skills'],
            offer: $item['offer'],
        );
    }

    /**
     * @return list<self>
     */
    public static function all(): array
    {
        return collect(config('expertise'))
            ->map(fn (array $item, string $slug) => self::fromConfig($slug, $item))
            ->values()
            ->all();
    }

    /**
     * Slugs of the services listed under this area (config only, not sent to React).
     *
     * @return list<string>
     */
    public static function serviceSlugs(string $slug): array
    {
        return config("expertise.{$slug}.services", []);
    }

    public static function find(string $slug): ?self
    {
        $item = config("expertise.{$slug}");

        return $item ? self::fromConfig($slug, $item) : null;
    }
}
