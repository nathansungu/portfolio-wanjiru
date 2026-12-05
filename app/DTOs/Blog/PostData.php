<?php

namespace App\DTOs\Blog;

use App\Models\Post;
use App\Services\PostCoverStorage;

/** Post for lists and cards; `body` (sanitized HTML) is only filled for detail and edit pages. */
final readonly class PostData
{
    public function __construct(
        public int $id,
        public string $slug,
        public string $title,
        public string $category,
        public string $excerpt,
        public int $minutes,
        public string $date,
        public bool $published,
        public ?string $body = null,
        public ?string $coverUrl = null,
        public ?string $coverSrcSet = null,
    ) {}

    public static function fromModel(Post $p, bool $withBody = false): self
    {
        return new self(
            $p->id,
            $p->slug,
            $p->title,
            $p->category,
            $p->excerpt(),
            $p->readingMinutes(),
            ($p->published_at ?? $p->updated_at)->format('j M Y'),
            $p->isPublished(),
            $withBody ? $p->body : null,
            app(PostCoverStorage::class)->url($p->cover_path),
            app(PostCoverStorage::class)->srcset($p->cover_path),
        );
    }

    /**
     * @param  iterable<Post>  $posts
     * @return list<self>
     */
    public static function collect(iterable $posts): array
    {
        $out = [];
        foreach ($posts as $p) {
            $out[] = self::fromModel($p);
        }

        return $out;
    }
}
