<?php

namespace App\Services;

/**
 * The full-width photo behind the home page's closing call to action (16:9,
 * shown with object-cover under a dark brand overlay).
 */
class BannerPhotoStorage extends PublicImageStorage
{
    protected function directory(): string
    {
        return 'banner';
    }

    public function ratio(): float
    {
        return 16 / 9;
    }

    public function recommendedWidth(): int
    {
        return 1200;
    }

    /** It spans the whole screen, so keep a larger master than the 960px WebP copies. */
    protected function masterWidth(): int
    {
        return 1600;
    }
}
