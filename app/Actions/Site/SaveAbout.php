<?php

namespace App\Actions\Site;

use App\DTOs\Site\SaveAboutData;
use App\Services\BannerPhotoStorage;
use App\Services\ProfilePhotoStorage;
use App\Services\SiteSettings;

class SaveAbout
{
    public function __construct(private SiteSettings $settings, private ProfilePhotoStorage $photos, private BannerPhotoStorage $banners) {}

    /** Text is stored as plain text and rendered by React (escaped), so no HTML can reach visitors. */
    public function handle(SaveAboutData $data): void
    {
        $this->settings->set('about.lead', $data->lead);
        $this->settings->set('about.story', $data->story);
        $this->settings->set('about.credentials', json_encode($data->credentials));

        if ($data->stats !== null) {
            $this->settings->set('about.stats', json_encode($data->stats));
        }

        if ($data->photo) {
            $old = $this->settings->get('profile.photo');
            $this->settings->set('profile.photo', $this->photos->store($data->photo));
            $this->photos->delete($old);
        }

        if ($data->banner) {
            $old = $this->settings->get('home.banner');
            $this->settings->set('home.banner', $this->banners->store($data->banner));
            $this->banners->delete($old);
        }
    }
}
