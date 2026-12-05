<?php

namespace App\Services;

/** The owner's portrait on the About page and home page. */
class ProfilePhotoStorage extends PublicImageStorage
{
    protected function directory(): string
    {
        return 'profile';
    }
}
