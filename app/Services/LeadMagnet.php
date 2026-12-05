<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The optional free download offered for confirming a newsletter subscription.
 * The PDF is on the private `local` disk; it is only served through an expiring
 * signed link, handed out after a subscriber confirms. Nothing shows until one is uploaded.
 */
class LeadMagnet
{
    private const DISK = 'local';

    public function __construct(private SiteSettings $settings) {}

    public function title(): ?string
    {
        return $this->path() ? $this->settings->get('newsletter.magnet_title') : null;
    }

    public function path(): ?string
    {
        return $this->settings->get('newsletter.magnet_path');
    }

    public function save(string $title, ?UploadedFile $file): void
    {
        if ($file) {
            $old = $this->path();
            $this->settings->set('newsletter.magnet_path', $file->store('magnets', self::DISK));
            if ($old) {
                Storage::disk(self::DISK)->delete($old);
            }
        }

        $this->settings->set('newsletter.magnet_title', $title);
    }

    public function remove(): void
    {
        if ($path = $this->path()) {
            Storage::disk(self::DISK)->delete($path);
        }
        $this->settings->set('newsletter.magnet_path', null);
        $this->settings->set('newsletter.magnet_title', null);
    }

    /** A link that works for 7 days, or null when there is nothing to give. */
    public function downloadUrl(): ?string
    {
        return $this->title() ? URL::temporarySignedRoute('newsletter.magnet', now()->addDays(7)) : null;
    }

    public function download(): StreamedResponse
    {
        $path = $this->path();
        abort_unless($path && Storage::disk(self::DISK)->exists($path), 404);

        return Storage::disk(self::DISK)->download($path, Str::slug((string) $this->title()).'.pdf');
    }
}
