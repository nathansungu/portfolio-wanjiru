<?php

use App\Models\Book;
use App\Models\Post;
use App\Services\BannerPhotoStorage;
use App\Services\BookCoverStorage;
use App\Services\PostCoverStorage;
use App\Services\ProfilePhotoStorage;
use App\Services\PublicImageStorage;
use App\Services\SiteSettings;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('photos:variants', function (ProfilePhotoStorage $photos, BookCoverStorage $covers, PostCoverStorage $postCovers, BannerPhotoStorage $banners, SiteSettings $settings) {
    // Re-crops every stored image to its shape and rewrites the JPEG master + WebP copies.
    $done = 0;
    $redo = function (PublicImageStorage $storage, ?string $path, Closure $save) use (&$done): void {
        if (! $path) {
            return;
        }
        try {
            $new = $storage->reprocess($path);
        } catch (Throwable $e) {
            $this->warn("Skipped {$path}: {$e->getMessage()}");

            return;
        }
        if ($new) {
            $save($new);
            $done++;
        } else {
            $this->warn("Missing file: {$path}");
        }
    };

    $redo($photos, $settings->get('profile.photo'), fn (string $p) => $settings->set('profile.photo', $p));
    $redo($banners, $settings->get('home.banner'), fn (string $p) => $settings->set('home.banner', $p));
    Book::withTrashed()->whereNotNull('cover_path')->each(fn (Book $b) => $redo($covers, $b->cover_path, fn (string $p) => $b->forceFill(['cover_path' => $p])->saveQuietly()));
    Post::withTrashed()->whereNotNull('cover_path')->each(fn (Post $post) => $redo($postCovers, $post->cover_path, fn (string $p) => $post->forceFill(['cover_path' => $p])->saveQuietly()));

    $this->info("Reprocessed {$done} image(s).");
})->purpose('Re-crop the profile photo, home banner and book/post covers and regenerate their responsive copies');

Schedule::command('orders:reconcile')->everyMinute()->withoutOverlapping();
Schedule::command('appointments:send-reminders')->everyFifteenMinutes()->withoutOverlapping();
