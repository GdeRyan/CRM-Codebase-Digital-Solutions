<?php

namespace Database\Factories;

use App\Enums\FeatureChangeOrigin;
use App\Enums\FeaturePriority;
use App\Enums\FeatureStatus;
use App\Models\ComplexityRate;
use App\Models\Project;
use App\Models\ProjectFeature;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProjectFeature>
 */
class ProjectFeatureFactory extends Factory
{
    protected $model = ProjectFeature::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'project_id' => Project::factory(),
            'complexity_rate_id' => ComplexityRate::factory(),
            'name' => fake()->randomElement([
                'Login & Autentikasi',
                'Dashboard Laporan',
                'Manajemen Pengguna',
                'Integrasi WhatsApp',
                'Export PDF',
            ]),
            'feature_cost' => fake()->numberBetween(1_000_000, 15_000_000),
            'description' => fake()->sentence(10),
            'priority' => fake()->randomElement(FeaturePriority::cases())->value,
            'change_origin' => FeatureChangeOrigin::Awal->value,
            'status' => FeatureStatus::Pending->value,
        ];
    }
}
