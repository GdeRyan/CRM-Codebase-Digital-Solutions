<?php

namespace Database\Factories;

use App\Enums\WhatsAppTemplateCategory;
use App\Models\WhatsAppTemplate;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WhatsAppTemplate>
 */
class WhatsAppTemplateFactory extends Factory
{
    protected $model = WhatsAppTemplate::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'Template '.fake()->unique()->words(2, true),
            'category' => fake()->randomElement(WhatsAppTemplateCategory::cases())->value,
            'message' => 'Halo {pic}, kami dari Codebase Digital Solutions terkait {company}.',
            'is_active' => true,
            'sort_order' => fake()->numberBetween(1, 20),
        ];
    }
}
