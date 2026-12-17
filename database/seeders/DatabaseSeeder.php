<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RolePermissionSeeder::class,
            InitialSetupSeeder::class,
            PaymentDefaultSeeder::class,
            FinanceDefaultSeeder::class,
        ]);
    }
}
