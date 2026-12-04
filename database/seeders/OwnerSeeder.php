<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;

class OwnerSeeder extends Seeder
{
    public function run(): void
    {
        $owner = config('portfolio.owner');

        if (blank($owner['email']) || blank($owner['password'])) {
            $this->command?->warn('OWNER_EMAIL / OWNER_PASSWORD not set; owner account skipped.');

            return;
        }

        // Role is not mass-assignable, so set it explicitly.
        $user = User::firstOrNew(['email' => $owner['email']]);
        $user->name = $owner['name'];
        $user->password = $owner['password'];
        $user->role = UserRole::Owner;
        $user->email_verified_at ??= now();
        $user->save();
    }
}
