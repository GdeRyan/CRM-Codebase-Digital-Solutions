<?php

namespace Tests\Feature;

use App\Enums\FollowUpStatus;
use App\Enums\FollowUpTopic;
use App\Enums\FollowUpTriggerMode;
use App\Models\Company;
use App\Models\CompanyPic;
use App\Models\FollowUp;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class FollowUpTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->user = User::factory()->create();
        $this->actingAs($this->user);
    }

    public function test_follow_up_index_can_be_rendered(): void
    {
        FollowUp::factory()->today()->create();

        $this->get('/follow-ups')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('FollowUps/Index')
                ->has('followUps.data', 1)
                ->has('counts')
                ->has('companies')
                ->has('triggerModes')
                ->has('topics')
                ->has('followUpStatuses')
                ->where('filters.tab', 'today'));
    }

    public function test_follow_up_create_route_redirects_to_index_dialog(): void
    {
        $this->get('/follow-ups/create')
            ->assertRedirect(route('follow-ups.index', ['create' => 1]));
    }

    public function test_follow_up_can_be_created_with_auto_stage_number(): void
    {
        $company = Company::factory()->create();
        $pic = CompanyPic::factory()->primary()->create(['company_id' => $company->id]);
        $project = Project::factory()->create(['company_id' => $company->id]);

        $payload = $this->payload($company, [
            'project_id' => $project->id,
            'pic_id' => $pic->id,
            'trigger_mode' => FollowUpTriggerMode::Outbound->value,
            'topic_type' => FollowUpTopic::Negosiasi->value,
            'scheduled_at' => now()->addDay()->format('Y-m-d H:i:s'),
            'next_follow_up_at' => now()->addDays(3)->format('Y-m-d H:i:s'),
            'is_project_updated' => true,
        ]);

        $this->from('/follow-ups')->post('/follow-ups', $payload)
            ->assertRedirect('/follow-ups')
            ->assertSessionHas('success');

        $first = FollowUp::firstOrFail();

        $this->assertDatabaseHas('follow_ups', [
            'id' => $first->id,
            'company_id' => $company->id,
            'project_id' => $project->id,
            'pic_id' => $pic->id,
            'handled_by' => $this->user->id,
            'stage_no' => 1,
            'trigger_mode' => FollowUpTriggerMode::Outbound->value,
            'topic_type' => FollowUpTopic::Negosiasi->value,
            'status' => FollowUpStatus::Pending->value,
            'is_project_updated' => true,
        ]);

        $this->from('/follow-ups')->post('/follow-ups', $payload)->assertRedirect('/follow-ups');

        $this->assertSame(2, FollowUp::where('project_id', $project->id)->latest('id')->firstOrFail()->stage_no);

        // Follow-up tanpa proyek punya urutan sendiri.
        $this->from('/follow-ups')->post('/follow-ups', $this->payload($company))->assertRedirect('/follow-ups');

        $companyLevel = FollowUp::where('company_id', $company->id)->whereNull('project_id')->firstOrFail();
        $this->assertSame(1, $companyLevel->stage_no);
    }

    public function test_follow_up_validation(): void
    {
        $this->from('/follow-ups')->post('/follow-ups', [])
            ->assertSessionHasErrors([
                'company_id',
                'trigger_mode',
                'topic_type',
                'scheduled_at',
                'status',
            ]);

        $company = Company::factory()->create();
        $otherCompany = Company::factory()->create();
        $otherPic = CompanyPic::factory()->create(['company_id' => $otherCompany->id]);
        $otherProject = Project::factory()->create(['company_id' => $otherCompany->id]);

        $this->post('/follow-ups', $this->payload($company, [
            'project_id' => $otherProject->id,
            'pic_id' => $otherPic->id,
            'status' => FollowUpStatus::Done->value,
            'summary_notes' => '',
        ]))->assertSessionHasErrors(['project_id', 'pic_id', 'summary_notes']);
    }

    public function test_follow_up_can_be_updated_and_soft_deleted(): void
    {
        $company = Company::factory()->create();
        $followUp = FollowUp::factory()->create([
            'company_id' => $company->id,
            'handled_by' => $this->user->id,
        ]);

        $this->put("/follow-ups/{$followUp->id}", $this->payload($company, [
            'status' => FollowUpStatus::Done->value,
            'summary_notes' => 'Meeting selesai dan kebutuhan sudah jelas.',
            'next_follow_up_at' => now()->addWeek()->format('Y-m-d H:i:s'),
            'scheduled_at' => $followUp->scheduled_at->format('Y-m-d H:i:s'),
        ]))->assertRedirect();

        $followUp->refresh();
        $this->assertSame(FollowUpStatus::Done, $followUp->status);
        $this->assertSame('Meeting selesai dan kebutuhan sudah jelas.', $followUp->summary_notes);
        $this->assertNotNull($followUp->next_follow_up_at);

        $this->delete("/follow-ups/{$followUp->id}")->assertRedirect();
        $this->assertSoftDeleted($followUp);
    }

    public function test_follow_up_tabs_and_filters_work(): void
    {
        $companyA = Company::factory()->create(['name' => 'PT Alpha']);
        $companyB = Company::factory()->create(['name' => 'PT Beta']);

        FollowUp::factory()->today()->create(['company_id' => $companyA->id]);
        FollowUp::factory()->overdue()->create(['company_id' => $companyA->id]);
        FollowUp::factory()->create([
            'company_id' => $companyB->id,
            'scheduled_at' => now()->addDays(3)->setTime(10, 0),
            'status' => FollowUpStatus::Pending->value,
        ]);
        FollowUp::factory()->done()->create([
            'company_id' => $companyB->id,
            'scheduled_at' => now()->subDays(3)->setTime(10, 0),
        ]);

        $this->get('/follow-ups?tab=overdue')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('followUps.data', 1)
                ->where('counts.today', 1)
                ->where('counts.overdue', 1)
                ->where('counts.upcoming', 1)
                ->where('counts.history', 1));

        $this->get('/follow-ups?tab=upcoming')
            ->assertInertia(fn (Assert $page) => $page->has('followUps.data', 1));

        $this->get('/follow-ups?tab=history')
            ->assertInertia(fn (Assert $page) => $page->has('followUps.data', 1));

        $this->get('/follow-ups?tab=history&company_id='.$companyA->id)
            ->assertInertia(fn (Assert $page) => $page->has('followUps.data', 0));

        $this->get('/follow-ups?tab=upcoming&q=Beta')
            ->assertInertia(fn (Assert $page) => $page->has('followUps.data', 1));
    }

    public function test_client_and_project_detail_include_follow_ups(): void
    {
        $company = Company::factory()->create();
        $pic = CompanyPic::factory()->primary()->create(['company_id' => $company->id]);
        $project = Project::factory()->create(['company_id' => $company->id]);
        FollowUp::factory()->create([
            'company_id' => $company->id,
            'project_id' => $project->id,
            'pic_id' => $pic->id,
            'handled_by' => $this->user->id,
        ]);

        $this->get("/clients/{$company->id}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Clients/Show')
                ->has('followUps', 1)
                ->has('followUpCompanies', 1)
                ->has('triggerModes')
                ->has('topics')
                ->has('followUpStatuses'));

        $this->get("/projects/{$project->id}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Projects/Show')
                ->has('followUps', 1)
                ->has('followUpCompanies', 1));
    }

    public function test_dashboard_shows_follow_up_today_and_overdue(): void
    {
        FollowUp::factory()->today()->count(2)->create();
        FollowUp::factory()->overdue()->create();

        $this->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard')
                ->where('stats.follow_ups_today', 2)
                ->where('stats.follow_ups_overdue', 1)
                ->has('followUpsToday', 2)
                ->has('followUpsOverdue', 1));
    }

    public function test_guest_cannot_access_follow_ups(): void
    {
        auth()->logout();

        $this->get('/follow-ups')->assertRedirect(route('login'));
        $this->post('/follow-ups', [])->assertRedirect(route('login'));
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(Company $company, array $overrides = []): array
    {
        return array_merge([
            'company_id' => $company->id,
            'project_id' => null,
            'pic_id' => null,
            'trigger_mode' => FollowUpTriggerMode::Outbound->value,
            'topic_type' => FollowUpTopic::Negosiasi->value,
            'scheduled_at' => now()->addDay()->format('Y-m-d H:i:s'),
            'status' => FollowUpStatus::Pending->value,
            'summary_notes' => null,
            'next_follow_up_at' => null,
            'is_project_updated' => false,
        ], $overrides);
    }
}
