<?php

namespace Database\Factories;

use App\Models\Source;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Factory ini membuat data sumber.
 * Data dipakai untuk pengujian.
 *
 * @extends Factory<Source>
 */
class SourceFactory extends Factory
{
    /**
     * Model yang dibuat factory ini.
     */
    protected $model = Source::class;

    /**
     * Definisikan data sumber palsu.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->word(),
            'icon' => 'globe',
            'color' => '#B5E61D',
            'is_active' => true,
            'sort_order' => fake()->numberBetween(0, 10),
        ];
    }
}
