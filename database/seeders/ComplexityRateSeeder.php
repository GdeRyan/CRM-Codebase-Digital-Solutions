<?php

namespace Database\Seeders;

use App\Enums\ComplexityLevel;
use App\Models\ComplexityRate;
use Illuminate\Database\Seeder;

/**
 * Seeder master tingkat kompleksitas fitur.
 */
class ComplexityRateSeeder extends Seeder
{
    public function run(): void
    {
        $rates = [
            ['level_name' => ComplexityLevel::Ringan->value, 'default_cost' => 1500000],
            ['level_name' => ComplexityLevel::Sedang->value, 'default_cost' => 3000000],
            ['level_name' => ComplexityLevel::Kompleks->value, 'default_cost' => 6000000],
            ['level_name' => ComplexityLevel::SangatKompleks->value, 'default_cost' => 10000000],
        ];

        foreach ($rates as $rate) {
            ComplexityRate::updateOrCreate(
                ['level_name' => $rate['level_name']],
                ['default_cost' => $rate['default_cost'], 'is_active' => true],
            );
        }
    }
}
