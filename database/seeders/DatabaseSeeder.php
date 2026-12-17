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
        // Data demo untuk UAT (hanya di lingkungan non-produksi)
        if (app()->environment() !== 'production') {
            $this->call(UatDemoSeeder::class);
        }
    }
}
