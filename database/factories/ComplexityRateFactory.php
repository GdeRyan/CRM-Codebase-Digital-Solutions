<?php

namespace Database\Factories;

use App\Enums\ComplexityLevel;
use App\Models\ComplexityRate;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ComplexityRate>
 */
class ComplexityRateFactory extends Factory
{
    protected $model = ComplexityRate::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'level_name' => fake()->unique()->randomElement(ComplexityLevel::cases())->value,
            'default_cost' => fake()->numberBetween(1_000_000, 10_000_000),
            'is_active' => true,
        ];
    }
}
