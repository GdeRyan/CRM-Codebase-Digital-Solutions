<?php

namespace Database\Factories;

use App\Enums\RetentionActivityType;
use App\Enums\RetentionStatus;
use App\Models\Company;
use App\Models\Project;
use App\Models\RetentionActivity;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RetentionActivity>
 */
class RetentionActivityFactory extends Factory
{
    protected $model = RetentionActivity::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'project_id' => null,
            'handled_by' => User::factory(),
            'activity_type' => fake()->randomElement(RetentionActivityType::cases())->value,
            'title' => fake()->sentence(4),
            'notes' => fake()->sentence(12),
            'activity_date' => now()->toDateString(),
            'status' => RetentionStatus::Selesai->value,
            'next_follow_up_at' => null,
        ];
    }

    public function forProject(Project $project): static
    {
        return $this->state(fn () => [
            'company_id' => $project->company_id,
            'project_id' => $project->id,
        ]);
    }

    public function needsFollowUp(?string $date = null): static
    {
        return $this->state(fn () => [
            'status' => RetentionStatus::TindakLanjut->value,
            'next_follow_up_at' => $date ?? now()->toDateString(),
        ]);
    }
}
