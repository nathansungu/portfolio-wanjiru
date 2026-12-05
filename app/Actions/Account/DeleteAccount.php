<?php

namespace App\Actions\Account;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DeleteAccount
{
    /**
     * Soft-deletes the account and scrubs the personal data on it. Orders,
     * requests and appointments stay for tax and audit records, but no longer
     * point at an identifiable person, and the email address is freed for reuse.
     */
    public function handle(User $user): void
    {
        DB::transaction(function () use ($user) {
            $user->passkeys()->delete();

            $user->forceFill([
                'name' => 'Deleted user',
                'email' => 'deleted-'.$user->id.'-'.Str::lower(Str::random(6)).'@deleted.invalid',
                'password' => Str::random(40),
                'remember_token' => null,
                'two_factor_secret' => null,
                'two_factor_recovery_codes' => null,
                'two_factor_confirmed_at' => null,
            ])->save();

            $user->delete();
        });
    }
}
