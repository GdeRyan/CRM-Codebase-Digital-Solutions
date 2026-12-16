<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Seeder ini membuat data dasar.
 * Tidak ada data demo di sini.
 * Cocok untuk database kosongan.
 */
class CleanSeeder extends Seeder
{
    /**
     * Jalankan seeder data dasar.
     */
    public function run(): void
    {
        $this->call([
            UserSeeder::class,
            SourceSeeder::class,
            ComplexityRateSeeder::class,
            WhatsAppTemplateSeeder::class,
        ]);
    }
}
