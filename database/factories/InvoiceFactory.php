<?php

namespace Database\Factories;

use App\Enums\InvoiceStatus;
use App\Models\Contract;
use App\Models\Invoice;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Invoice>
 */
class InvoiceFactory extends Factory
{
    protected $model = Invoice::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'contract_id' => Contract::factory(),
            'milestone_id' => null,
            'payment_id' => null,
            'invoice_number' => 'INV/'.now()->format('Y').'/'.Str::upper(fake()->unique()->bothify('####')),
            'issue_date' => now()->toDateString(),
            'due_date' => now()->addDays(14)->toDateString(),
            'amount' => fake()->numberBetween(5_000_000, 50_000_000),
            'status' => InvoiceStatus::Draft->value,
            'notes' => null,
            'paid_at' => null,
        ];
    }
}
