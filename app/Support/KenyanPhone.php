<?php

namespace App\Support;

/** Kenyan mobile numbers, stored as 2547XXXXXXXX / 2541XXXXXXXX. */
final class KenyanPhone
{
    /** Accepts 07.., 01.., 7.., +254.., 254.. with spaces or dashes. */
    public const PATTERN = '/^(\+?254|0)?[17]\d{8}$/';

    public static function normalize(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';

        return match (true) {
            str_starts_with($digits, '254') => $digits,
            str_starts_with($digits, '0') => '254'.substr($digits, 1),
            default => '254'.$digits,
        };
    }

    public static function isValid(string $phone): bool
    {
        return preg_match(self::PATTERN, preg_replace('/[\s-]+/', '', $phone) ?? '') === 1;
    }

    /** +254 712 345 678 */
    public static function display(string $normalized): string
    {
        return '+'.substr($normalized, 0, 3).' '.substr($normalized, 3, 3).' '.substr($normalized, 6, 3).' '.substr($normalized, 9);
    }
}
