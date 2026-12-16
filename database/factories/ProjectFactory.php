<?php

namespace Database\Factories;

use App\Enums\ProjectOutcome;
use App\Enums\ServiceType;
use App\Models\Company;
use App\Models\Project;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Factory ini membuat data proyek perusahaan.
 *
 * @extends Factory<Project>
 */
class ProjectFactory extends Factory
{
    protected $model = Project::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'name' => fake()->randomElement([
                'Website Company Profile',
                'Aplikasi Kasir',
                'Landing Page Produk',
                'Dashboard Internal',
                'Sistem Informasi Sekolah',
            ]),
            'description' => fake()->sentence(12),
            'service_type' => fake()->randomElement(ServiceType::cases())->value,
            'deadline' => now()->addDays(fake()->numberBetween(14, 90))->toDateString(),
            'problem_solved' => fake()->paragraph(3),
            'required_features' => fake()->paragraph(3),
            'business_rules' => fake()->paragraph(3),
            'final_outcome' => null,
            'outcome_reason' => null,
            'decided_at' => null,
            'created_by' => null,
            'updated_by' => null,
        ];
    }

    public function withOutcome(ProjectOutcome $outcome): static
    {
        return $this->state(fn () => [
            'final_outcome' => $outcome->value,
            'outcome_reason' => $outcome === ProjectOutcome::Deal ? null : 'Alasan hasil demo.',
            'decided_at' => now(),
        ]);
    }
}
