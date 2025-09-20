<?php

namespace Database\Seeders;

use App\Models\User;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();

        $this->call([
            RoleSeeder::class,
            PresenceCodeSeeder::class,
            WorkGroupSeeder::class,
            WorkShiftSeeder::class,

            AdminUserSeeder::class,
            PayrollComponentSeeder::class,
        ]);
    }
}
