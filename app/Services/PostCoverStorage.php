<?php

namespace App\Services;

/** Optional blog post cover images; also used as the post's share (og:image) picture. */
class PostCoverStorage extends PublicImageStorage
{
    protected function directory(): string
    {
        return 'posts';
    }
}
