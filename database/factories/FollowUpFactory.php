<?php

namespace Database\Factories;

use App\Enums\FollowUpStatus;
use App\Enums\FollowUpTopic;
use App\Enums\FollowUpTriggerMode;
use App\Models\Company;
use App\Models\FollowUp;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Factory ini membuat data follow-up.
 *
 * @extends Factory<FollowUp>
 */
class FollowUpFactory extends Factory
{
    protected $model = FollowUp::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'project_id' => null,
            'handled_by' => User::factory(),
            'pic_id' => null,
            'stage_no' => 1,
            'trigger_mode' => fake()->randomElement(FollowUpTriggerMode::cases())->value,
            'topic_type' => fake()->randomElement(FollowUpTopic::cases())->value,
            'scheduled_at' => now()->addDay()->setTime(10, 0),
            'status' => FollowUpStatus::Pending->value,
            'summary_notes' => null,
            'next_follow_up_at' => null,
            'is_project_updated' => false,
        ];
    }

    public function done(): static
    {
        return $this->state(fn () => [
            'status' => FollowUpStatus::Done->value,
            'summary_notes' => 'Hasil meeting dengan klien.',
        ]);
    }

    public function today(): static
    {
        return $this->state(fn () => [
            'status' => FollowUpStatus::Pending->value,
            'scheduled_at' => now()->setTime(10, 0),
        ]);
    }

    public function overdue(): static
    {
        return $this->state(fn () => [
            'status' => FollowUpStatus::Pending->value,
            'scheduled_at' => now()->subDay()->setTime(10, 0),
        ]);
    }
}
