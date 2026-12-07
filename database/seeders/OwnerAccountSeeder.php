<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class OwnerAccountSeeder extends Seeder
{
    public function run(): void
    {
        $email = env('EVDMS_OWNER_EMAIL');
        $password = env('EVDMS_OWNER_PASSWORD');
        if (! $email || ! $password) {
            $this->command?->warn('Owner account was not created. Set EVDMS_OWNER_EMAIL and EVDMS_OWNER_PASSWORD before running db:seed.');
            return;
        }

        // Create once; repeated db:seed runs must never silently reset the owner's password.
        $user = User::firstOrCreate(
            ['email' => strtolower($email)],
            [
                'name' => env('EVDMS_OWNER_NAME', 'Dealership Owner'),
                'password' => Hash::make($password),
                'is_active' => true,
                'email_verified_at' => now(),
            ],
        );

        $user->syncRoles([Role::findOrCreate('Owner', 'web')]);
    }
}
