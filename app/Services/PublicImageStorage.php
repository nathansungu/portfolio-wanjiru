<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Public images (portrait, book covers, post covers) live on the `public` disk
 * (run `php artisan storage:link`). Any photo is accepted: ImageProcessor turns it
 * upright, strips metadata and crops it to this image's shape, then we save a JPEG
 * master plus WebP copies at a few widths for `srcset`. The upload itself is not kept.
 */
abstract class PublicImageStorage
{
    private const DISK = 'public';

    /** @var list<int> */
    public const WIDTHS = [320, 640, 960];

    public function __construct(protected ImageProcessor $processor) {}

    /** Folder on the public disk, e.g. "profile". */
    abstract protected function directory(): string;

    /** Width ÷ height the image is cropped to; matches how the site displays it. */
    abstract public function ratio(): float;

    /** Below this width the image is accepted but may look soft. */
    abstract public function recommendedWidth(): int;

    protected function masterWidth(): int
    {
        return 1200;
    }

    public function store(UploadedFile $file): string
    {
        return $this->write((string) $file->getRealPath());
    }

    /** Re-crops an already stored image into a new path and deletes the old files. */
    public function reprocess(string $path): ?string
    {
        $disk = Storage::disk(self::DISK);
        if (! $disk->exists($path)) {
            return null;
        }

        $new = $this->write($disk->path($path));
        $this->delete($path);

        return $new;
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

    private function write(string $source): string
    {
        $rendered = $this->processor->render($source, $this->ratio(), $this->masterWidth(), self::WIDTHS);

        $disk = Storage::disk(self::DISK);
        $path = $this->directory().'/'.Str::random(40).'.jpg';
        $disk->put($path, $rendered['master']);
        foreach ($rendered['variants'] as $width => $bytes) {
            $disk->put($this->variantPath($path, $width), $bytes);
        }

        return $path;
    }

    private function variantPath(string $path, int $width): string
    {
        return preg_replace('/\.[^.\/]+$/', '', $path)."-{$width}.webp";
    }
}
