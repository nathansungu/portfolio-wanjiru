<?php

use App\Services\ProfilePhotoStorage;
use App\Services\SiteSettings;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('photos:variants', function (ProfilePhotoStorage $photos, SiteSettings $settings) {
    $path = $settings->get('profile.photo');
    if (! $path) {
        $this->info('No profile photo set.');

        return;
    }
    $photos->makeVariants($path);
    $this->info('Responsive copies written for '.$path);
})->purpose('Generate WebP srcset copies of the current profile photo');

Schedule::command('orders:reconcile')->everyMinute()->withoutOverlapping();
Schedule::command('appointments:send-reminders')->everyFifteenMinutes()->withoutOverlapping();
