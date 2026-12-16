<?php

namespace Database\Factories;

use App\Enums\ProposalStatus;
use App\Models\Project;
use App\Models\Proposal;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Factory ini membuat data proposal.
 *
 * @extends Factory<Proposal>
 */
class ProposalFactory extends Factory
{
    protected $model = Proposal::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'project_id' => Project::factory(),
            'follow_up_id' => null,
            'version_label' => 'v1.0',
            'file_url' => null,
            'revision_notes' => null,
            'snapshot_total_cost' => fake()->numberBetween(5_000_000, 80_000_000),
            'status' => ProposalStatus::Draft->value,
            'is_approved' => false,
            'uploaded_by' => User::factory(),
        ];
    }

    public function status(ProposalStatus $status): static
    {
        return $this->state(fn () => [
            'status' => $status->value,
            'is_approved' => $status === ProposalStatus::Approved,
        ]);
    }
}
