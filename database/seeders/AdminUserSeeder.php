<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Creates/updates the first admin user from environment variables.
 *
 * Set ADMIN_NAME / ADMIN_EMAIL / ADMIN_PASSWORD in .env before seeding.
 * The .env.example values are PLACEHOLDERS — always change the password
 * before deploying, and change it again after first login.
 */
class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $email = env('ADMIN_EMAIL');
        $password = env('ADMIN_PASSWORD');

        if (! $email || ! $password) {
            $this->command?->warn('ADMIN_EMAIL / ADMIN_PASSWORD not set — skipping admin user seed.');
            return;
        }

        User::updateOrCreate(
            ['email' => $email],
            [
                'name' => env('ADMIN_NAME', 'Aarem Admin'),
                'password' => Hash::make($password),
                'role' => 'admin',
                'email_verified_at' => now(),
            ]
        );

        if ($password === 'change-me-please') {
            $this->command?->warn('Admin seeded with the PLACEHOLDER password from .env.example — change ADMIN_PASSWORD and re-seed, or change it after login, before going live.');
        }
    }
}
