<?php

namespace App\Support;

use Illuminate\Support\Str;

/** "wanjiru@gmail.com" -> "wa*****@gmail.com": enough to recognise, not to harvest. */
final class MaskedEmail
{
    public static function mask(string $email): string
    {
        [$name, $domain] = explode('@', $email, 2) + [1 => ''];

        return Str::substr($name, 0, 2).str_repeat('*', max(1, strlen($name) - 2)).'@'.$domain;
    }
}
