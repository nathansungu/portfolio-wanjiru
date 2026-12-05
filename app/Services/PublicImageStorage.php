<?php

namespace App\Services;

use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * Public images (portrait, book covers) live on the `public` disk (run `php artisan storage:link`).
 * Every upload also gets WebP copies at a few widths, served through `srcset` so phones
 * download a small file instead of the full-size original.
 */
abstract class PublicImageStorage
{
    private const DISK = 'public';

    /** Folder on the public disk, e.g. "profile". */
    abstract protected function directory(): string;

    /** @var list<int> */
    public const WIDTHS = [320, 640, 960];

    public function store(UploadedFile $file): string
    {
        $path = $file->store($this->directory(), self::DISK);
        $this->makeVariants($path);

        return $path;
    }

    public function delete(?string $path): void
    {
        if ($path) {
            Storage::disk(self::DISK)->delete([$path, ...array_map(fn (int $w) => $this->variantPath($path, $w), self::WIDTHS)]);
        }
    }

    public function url(?string $path): ?string
    {
        return $path ? Storage::disk(self::DISK)->url($path) : null;
    }

    /** "url 320w, url 640w, ..." for the variants that exist, or null (the original is used). */
    public function srcset(?string $path): ?string
    {
        if (! $path) {
            return null;
        }

        $disk = Storage::disk(self::DISK);
        $parts = [];
        foreach (self::WIDTHS as $w) {
            if ($disk->exists($this->variantPath($path, $w))) {
                $parts[] = $disk->url($this->variantPath($path, $w))." {$w}w";
            }
        }

        return $parts ? implode(', ', $parts) : null;
    }

    /** Writes the WebP copies; never upscales. Safe to re-run. */
    public function makeVariants(string $path): void
    {
        $disk = Storage::disk(self::DISK);
        $source = $this->load($disk->path($path));
        if (! $source) {
            return;
        }

        $width = imagesx($source);
        $height = imagesy($source);

        foreach (self::WIDTHS as $w) {
            if ($w > $width && $w !== self::WIDTHS[0]) {
                continue;
            }
            $target = min($w, $width);
            $resized = imagescale($source, $target, (int) round($height * $target / $width), IMG_BICUBIC);
            if ($resized === false) {
                continue;
            }
            ob_start();
            imagewebp($resized, null, 80);
            $disk->put($this->variantPath($path, $w), (string) ob_get_clean());
        }
    }

    private function variantPath(string $path, int $width): string
    {
        return preg_replace('/\.[^.\/]+$/', '', $path)."-{$width}.webp";
    }

    private function load(string $file): ?GdImage
    {
        $image = match (@exif_imagetype($file) ?: (getimagesize($file)[2] ?? null)) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($file),
            IMAGETYPE_PNG => @imagecreatefrompng($file),
            IMAGETYPE_WEBP => @imagecreatefromwebp($file),
            default => false,
        };

        return $image ?: null;
    }
}
