<?php

namespace Database\Factories;

use App\Models\Company;
use App\Models\CompanyPic;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Factory ini membuat data PIC perusahaan.
 *
 * @extends Factory<CompanyPic>
 */
class CompanyPicFactory extends Factory
{
    protected $model = CompanyPic::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $phone = '62'.fake()->numerify('8##########');

        return [
            'company_id' => Company::factory(),
            'name' => fake()->name(),
            'position' => fake()->jobTitle(),
            'phone' => $phone,
            'normalized_phone' => $phone,
            'email' => fake()->unique()->safeEmail(),
            'is_primary' => false,
            'is_active' => true,
        ];
    }

    public function primary(): static
    {
        return $this->state(fn () => ['is_primary' => true]);
    }
}
