<?php

namespace Database\Factories;

use App\Enums\ContractStatus;
use App\Models\Company;
use App\Models\Contract;
use App\Models\Project;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * Factory ini membuat data kontrak.
 *
 * @extends Factory<Contract>
 */
class ContractFactory extends Factory
{
    protected $model = Contract::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'project_id' => Project::factory(),
            'contract_number' => 'SPK/'.now()->format('Y').'/'.Str::upper(fake()->unique()->bothify('####')),
            'base_contract_value' => fake()->numberBetween(5_000_000, 100_000_000),
            'contract_file_url' => null,
            'signed_file_url' => null,
            'status' => ContractStatus::Draft->value,
            'is_approved_signed' => false,
            'approved_by_name' => null,
            'signed_at' => null,
        ];
    }

    public function active(): static
    {
        return $this->state(fn () => [
            'status' => ContractStatus::Aktif->value,
            'is_approved_signed' => true,
            'approved_by_name' => fake()->name(),
            'signed_file_url' => 'contracts/demo-spk.pdf',
            'signed_at' => now(),
        ]);
    }
}
