<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\User;
use App\Support\KenyanPhone;
use Illuminate\Support\Facades\Cache;

/**
 * The public phone and WhatsApp number come from the owner's account (Settings → Profile),
 * so there is one place to change them. Cached; cleared whenever the owner is saved.
 */
class PublicContact
{
    public const CACHE_KEY = 'public_contact.owner_phone';

    /** @return array{phone: string, phoneHref: string, whatsapp: string}|null null until the owner sets a phone */
    public function get(): ?array
    {
        $phone = Cache::rememberForever(self::CACHE_KEY, fn () => (string) User::where('role', UserRole::Owner)->value('phone'));

        if ($phone === '') {
            return null;
        }

        return [
            'phone' => KenyanPhone::display($phone),
            'phoneHref' => 'tel:+'.$phone,
            'whatsapp' => 'https://wa.me/'.$phone,
        ];
    }

    public static function forget(): void
    {
        Cache::forget(self::CACHE_KEY);
    }
}
