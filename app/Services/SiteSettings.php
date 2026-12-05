<?php

namespace App\Services;

use App\Models\SiteSetting;
use Illuminate\Support\Facades\Cache;

/** Owner-editable site content. Callers pass a config fallback, so a fresh install still renders. */
class SiteSettings
{
    private const CACHE_KEY = 'site_settings.all';

    public function get(string $key, ?string $default = null): ?string
    {
        $value = $this->all()[$key] ?? null;

        return $value === null || $value === '' ? $default : $value;
    }

    public function set(string $key, ?string $value): void
    {
        SiteSetting::updateOrCreate(['key' => $key], ['value' => $value]);

        Cache::forget(self::CACHE_KEY);
    }

    /** One cached query serves every read on every page. @return array<string, string|null> */
    private function all(): array
    {
        return Cache::rememberForever(self::CACHE_KEY, fn () => SiteSetting::pluck('value', 'key')->all());
    }
}
