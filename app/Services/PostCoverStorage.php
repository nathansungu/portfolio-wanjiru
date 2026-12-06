<?php

namespace App\Services;

/** Optional blog post covers, 1200 × 630: shown on the post and used as its share (og:image) picture. */
class PostCoverStorage extends PublicImageStorage
{
    protected function directory(): string
    {
        return 'posts';
    }

    public function ratio(): float
    {
        return 1200 / 630;
    }

    public function recommendedWidth(): int
    {
        return 1200;
    }
}
