<?php

/*
|--------------------------------------------------------------------------
| Seeder settings
|--------------------------------------------------------------------------
|
| TEMPORARY: the initial passwords are hardcoded below. They are only used
| when seeding; users created later in the web app choose their own.
| Set SEED_ADMIN_PASSWORD / SEED_ENGINEER_PASSWORD in the environment to
| override them (recommended before real production use).
|
*/

return [
    'admin_password' => env('SEED_ADMIN_PASSWORD') ?: 'admin@123',
    'engineer_password' => env('SEED_ENGINEER_PASSWORD') ?: 'test@1234',

    // TechmastersSeeder resets seedable bank, engineer, and ATM data.
    // Operational call, maintenance, and job-card records are cleared and not seeded.
    'allow_reset' => (bool) env('SEED_ALLOW_RESET', false),
];
