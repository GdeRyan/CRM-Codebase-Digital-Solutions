<?php

namespace Tests\Feature;

use App\Enums\ProposalStatus;
use App\Models\Contract;
use App\Models\FollowUp;
use App\Models\Payment;
use App\Models\Project;
use App\Models\Proposal;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class NotificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->actingAs(User::factory()->create());
    }

    public function test_notifications_page_shows_active_reminders(): void
    {
        FollowUp::factory()->overdue()->create();

        $proposalProject = Project::factory()->create();
        Proposal::factory()->create([
            'project_id' => $proposalProject->id,
            'status' => ProposalStatus::Sent->value,
        ]);

        $contract = Contract::factory()->create();
        Payment::factory()->create([
            'contract_id' => $contract->id,
            'verification_status' => 'pending',
        ]);

        Project::factory()->create([
            'deadline' => now()->addDays(2)->toDateString(),
        ]);

        $this->get('/notifications')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Notifications/Index')
                ->has('notifications', 5)
                ->where('summary.total', 5)
                ->where('summary.danger', 1)
                ->where('summary.warning', 3)
                ->where('summary.info', 1)
                ->where('notifications.0.severity', 'danger')
                ->where('notifications.0.type', 'follow_up'));
    }

    public function test_notification_count_is_shared_to_layout_props(): void
    {
        FollowUp::factory()->today()->create();
        FollowUp::factory()->overdue()->create();

        $this->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard')
                ->where('notificationCount', 2));
    }

    public function test_notifications_page_shows_empty_state_when_no_reminders(): void
    {
        $this->get('/notifications')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Notifications/Index')
                ->has('notifications', 0)
                ->where('summary.total', 0));
    }

    public function test_reminder_translations_exist_for_both_locales(): void
    {
        $keys = [
            'follow_up_today',
            'follow_up_overdue',
            'proposal_sent',
            'proposal_revision',
            'contract_pending',
            'contract_pending_desc',
            'payment_pending',
            'project_deadline',
            'project_overdue',
            'project_deadline_desc',
            'retention_follow_up_due',
            'retention_follow_up_overdue',
            'retention_follow_up_desc',
        ];

        $this->assertNotSame('followUps.card.noProject', __('followUps.card.noProject'));

        foreach (['id', 'en'] as $locale) {
            app()->setLocale($locale);

            foreach ($keys as $key) {
                $translation = __('notifications.items.'.$key);

                $this->assertNotSame('notifications.items.'.$key, $translation);
                $this->assertStringNotContainsString('notifications.', $translation);
            }
        }
    }
}
