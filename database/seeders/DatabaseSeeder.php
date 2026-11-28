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
        $this->call([
            UserSeeder::class,
            CategoryProductSeeder::class,
            CustomerSeeder::class,
            RestockSeeder::class,
            TransactionSeeder::class,
            CapitalExpenseSeeder::class,
        ]);
    }
}
