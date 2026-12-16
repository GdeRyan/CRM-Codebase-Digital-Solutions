<?php

namespace Database\Factories;

use App\Enums\MilestonePaymentStatus;
use App\Enums\MilestoneWorkStatus;
use App\Models\Contract;
use App\Models\Milestone;
use App\Models\Project;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Factory ini membuat data milestone.
 *
 * @extends Factory<Milestone>
 */
class MilestoneFactory extends Factory
{
    protected $model = Milestone::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'project_id' => Project::factory(),
            'contract_id' => null,
            'sequence_no' => 1,
            'title' => fake()->randomElement(['DP 50%', 'Termin 1', 'Pelunasan']),
            'due_date' => now()->addWeeks(2)->toDateString(),
            'work_status' => MilestoneWorkStatus::BelumMulai->value,
            'termin_amount' => fake()->numberBetween(5_000_000, 30_000_000),
            'payment_status' => MilestonePaymentStatus::Pending->value,
        ];
    }

    public function forContract(Contract $contract): static
    {
        return $this->state(fn () => [
            'project_id' => $contract->project_id,
            'contract_id' => $contract->id,
        ]);
    }
}
