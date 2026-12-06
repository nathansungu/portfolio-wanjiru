<?php

namespace App\Actions\Site;

use App\Services\BannerPhotoStorage;
use App\Services\SiteSettings;

class RemoveBannerPhoto
{
    public function __construct(private SiteSettings $settings, private BannerPhotoStorage $banners) {}

    public function handle(): void
    {
        $this->banners->delete($this->settings->get('home.banner'));
        $this->settings->set('home.banner', null);
    }
}
