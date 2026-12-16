<?php

namespace Database\Factories;

use App\Enums\CompanyStatus;
use App\Models\Company;
use App\Models\Source;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * Factory ini membuat data perusahaan.
 *
 * @extends Factory<Company>
 */
class CompanyFactory extends Factory
{
    protected $model = Company::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->company();
        $phone = '62'.fake()->numerify('8##########');

        return [
            'name' => $name,
            'normalized_name' => Str::of($name)
                ->lower()
                ->ascii()
                ->replaceMatches('/[^a-z0-9 ]/', ' ')
                ->squish()
                ->toString(),
            'sector' => fake()->randomElement(['Retail', 'Teknologi', 'Pendidikan', 'Kesehatan', 'Konstruksi']),
            'address' => fake()->address(),
            'website' => fake()->url(),
            'phone' => $phone,
            'normalized_phone' => $phone,
            'email' => fake()->unique()->safeEmail(),
            'source_id' => Source::factory(),
            'status' => CompanyStatus::Baru->value,
            'created_by' => null,
            'updated_by' => null,
        ];
    }

    public function followUp(): static
    {
        return $this->state(fn () => ['status' => CompanyStatus::FollowUp->value]);
    }
}
