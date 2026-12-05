<?php

namespace App\Actions\Clients;

use App\DTOs\Clients\ClientResult;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Str;

/**
 * Resolves the client account for a guest who supplied their details.
 *
 * An existing account is reused as-is; callers must never log the guest in as
 * that user. A new account gets a random password and is unverified: the
 * emailed set-password link is how the person proves they own the address.
 */
class FindOrCreateClient
{
    public function handle(string $name, string $email): ClientResult
    {
        $email = Str::lower(trim($email));

        $existing = User::where('email', $email)->first();

        if ($existing) {
            return new ClientResult($existing, false);
        }

        $user = new User(['name' => trim($name), 'email' => $email, 'password' => Str::random(40)]);
        $user->role = UserRole::Client;
        $user->save();

        return new ClientResult($user, true);
    }
}
