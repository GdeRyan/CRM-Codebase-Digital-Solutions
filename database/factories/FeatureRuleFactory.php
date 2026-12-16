<?php

namespace Database\Factories;

use App\Models\FeatureRule;
use App\Models\ProjectFeature;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FeatureRule>
 */
class FeatureRuleFactory extends Factory
{
    protected $model = FeatureRule::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'feature_id' => ProjectFeature::factory(),
            'rule_title' => fake()->sentence(4),
            'rule_detail' => fake()->paragraph(2),
            'is_active' => true,
        ];
    }
}
