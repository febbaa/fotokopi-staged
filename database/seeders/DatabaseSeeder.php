<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /** Semua data demo. Tiap seeder juga bisa dijalankan sendiri. */
    public function run(): void
    {
        $this->call([UserSeeder::class, MasterDataSeeder::class, StockSeeder::class, OrderSeeder::class]);
    }
}
