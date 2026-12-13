<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Batch 2: admin user (from .env) + demonstration content.
     * Real content replaces the demo seed from the admin panel (Batch 0/3).
     */
    public function run(): void
    {
        $this->call([
            AdminUserSeeder::class,
            DemoContentSeeder::class,
        ]);
    }
}
