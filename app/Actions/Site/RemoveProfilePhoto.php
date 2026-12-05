<?php

namespace App\Actions\Site;

use App\Services\ProfilePhotoStorage;
use App\Services\SiteSettings;

class RemoveProfilePhoto
{
    public function __construct(private SiteSettings $settings, private ProfilePhotoStorage $photos) {}

    public function handle(): void
    {
        $this->photos->delete($this->settings->get('profile.photo'));
        $this->settings->set('profile.photo', null);
    }
}
