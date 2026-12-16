<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

/**
 * Seeder utama aplikasi CRM.
 * Seeder ini memanggil seeder lain.
 * Data demo hanya untuk lokal.
 */
class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Jalankan seeder aplikasi.
     */
    public function run(): void
    {
        // Data dasar selalu tersedia.
        $this->call(CleanSeeder::class);

        // Data demo hanya untuk lingkungan lokal.
        if (app()->environment('local')) {
            $this->call(DemoDataSeeder::class);
        }
    }
}
