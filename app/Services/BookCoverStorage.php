<?php

namespace App\Services;

/** Optional uploaded book covers. Books without one get the cover drawn in CSS. */
class BookCoverStorage extends PublicImageStorage
{
    protected function directory(): string
    {
        return 'covers';
    }
}
