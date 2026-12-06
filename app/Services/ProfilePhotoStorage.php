<?php

namespace App\Services;

/** The owner's portrait on the About page and home page (5:6, as Portrait shows it). */
class ProfilePhotoStorage extends PublicImageStorage
{
    protected function directory(): string
    {
        return 'profile';
    }

    public function ratio(): float
    {
        return 5 / 6;
    }

    public function recommendedWidth(): int
    {
        return 600;
    }
}
