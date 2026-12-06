<?php

namespace App\Actions\Clients;

use App\DTOs\Clients\NewClientData;
use App\Enums\UserRole;
use App\Events\ClientAccountCreated;
use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CreateClient
{
    /**
     * The owner adds a client by hand. This is the only place the owner
     * creates accounts: orders, requests and appointments she records are
     * always for an existing client. The client gets a set-password invite
     * (never a password).
     *
     * @throws ValidationException when the email is already registered
     */
    public function handle(NewClientData $data): User
    {
        $email = Str::lower(trim($data->email));

        if (User::withTrashed()->where('email', $email)->exists()) {
            throw ValidationException::withMessages(['email' => 'A user with this email already exists. Search for them instead.']);
        }

        $user = new User([
            'name' => trim($data->name),
            'email' => $email,
            'phone' => $data->phone,
            'password' => Str::random(40),
        ]);
        $user->role = UserRole::Client;
        $user->save();

        ClientAccountCreated::dispatch($user);

        return $user;
    }
}
