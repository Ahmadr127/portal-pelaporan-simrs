<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Roles/permissions saja. User login berasal dari db_user (auto-provision).
        $this->call([
            RolePermissionSeeder::class,
        ]);
    }
}
