<?php

namespace Database\Factories;

use App\Enums\PaymentType;
use App\Enums\PaymentVerificationStatus;
use App\Models\Contract;
use App\Models\Payment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Factory ini membuat data pembayaran.
 *
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
{
    protected $model = Payment::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'contract_id' => Contract::factory(),
            'milestone_id' => null,
            'payment_type' => fake()->randomElement(PaymentType::cases())->value,
            'amount' => fake()->numberBetween(5_000_000, 40_000_000),
            'proof_file_url' => null,
            'verification_status' => PaymentVerificationStatus::Pending->value,
            'paid_at' => null,
        ];
    }

    public function verified(): static
    {
        return $this->state(fn () => [
            'verification_status' => PaymentVerificationStatus::Terverifikasi->value,
            'proof_file_url' => 'payments/demo-proof.pdf',
            'paid_at' => now(),
        ]);
    }
}
