<?php

namespace App\Services;

use App\Mail\TwoFactorCodeMail;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;

/**
 * Six-digit one-time login code sent by email. Codes are stored only as a
 * keyed hash, expire after 10 minutes, die after 5 wrong attempts and are
 * single-use.
 */
class EmailTwoFactor
{
    private const TTL_MINUTES = 10;

    private const MAX_ATTEMPTS = 5;

    public function issue(User $user): void
    {
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        Cache::put($this->key($user), ['hash' => $this->hash($code), 'attempts' => 0], now()->addMinutes(self::TTL_MINUTES));

        Mail::to($user->email)->send(new TwoFactorCodeMail($user, $code, self::TTL_MINUTES));
    }

    public function hasPendingCode(User $user): bool
    {
        return Cache::has($this->key($user));
    }

    public function verify(User $user, string $code): bool
    {
        $entry = Cache::get($this->key($user));

        if (! $entry) {
            return false;
        }

        if ($entry['attempts'] >= self::MAX_ATTEMPTS) {
            Cache::forget($this->key($user));

            return false;
        }

        if (! hash_equals($entry['hash'], $this->hash($code))) {
            $entry['attempts']++;
            Cache::put($this->key($user), $entry, now()->addMinutes(self::TTL_MINUTES));

            return false;
        }

        Cache::forget($this->key($user));

        return true;
    }

    private function hash(string $code): string
    {
        return hash_hmac('sha256', $code, (string) config('app.key'));
    }

    private function key(User $user): string
    {
        return 'two-factor-email.'.$user->id;
    }
}
