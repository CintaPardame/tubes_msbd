<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database with complete MSBD dummy data.
     */
    public function run(): void
    {
        $this->call([
            CoffeeShopSeeder::class,
            AdminFeatureSeeder::class,
            MsbdDummyDataSeeder::class,
        ]);
    }
}
