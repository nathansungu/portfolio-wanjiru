<?php

namespace App\Services;

/** Optional uploaded book covers (3:4, as BookCover shows them). Books without one get the cover drawn in CSS. */
class BookCoverStorage extends PublicImageStorage
{
    protected function directory(): string
    {
        return 'covers';
    }

    public function ratio(): float
    {
        return 3 / 4;
    }

    public function recommendedWidth(): int
    {
        return 600;
    }
}
