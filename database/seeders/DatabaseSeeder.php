<?php
// database/seeders/DatabaseSeeder.php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application accounts and the current bank, engineer, and ATM data.
     *
     * Requires SEED_ADMIN_PASSWORD and SEED_ENGINEER_PASSWORD.
     */
    public function run(): void
    {
        $this->call([
            AdminUserSeeder::class,
            TechmastersSeeder::class,
        ]);
    }
}
