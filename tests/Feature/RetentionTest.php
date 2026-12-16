<?php

namespace Tests\Feature;

use App\Enums\CompanyStatus;
use App\Enums\RetentionActivityType;
use App\Enums\RetentionStatus;
use App\Models\Company;
use App\Models\Project;
use App\Models\RetentionActivity;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class RetentionTest extends TestCase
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

    public function test_retention_index_lists_activities_with_filters_and_tabs(): void
    {
        [$company, $project] = $this->makeRetensiCompanyWithProject();
        $activeCompany = Company::factory()->create([
            'name' => 'PT Bukan Retensi',
            'status' => CompanyStatus::Aktif->value,
        ]);

        $done = RetentionActivity::factory()->forProject($project)->create([
            'activity_type' => RetentionActivityType::Monitoring->value,
            'title' => 'Monitoring server mingguan',
            'activity_date' => now()->subDays(2)->toDateString(),
            'status' => RetentionStatus::Selesai->value,
        ]);
        $followUp = RetentionActivity::factory()->forProject($project)->create([
            'activity_type' => RetentionActivityType::CheckIn->value,
            'title' => 'Tindak lanjut pelatihan admin',
            'notes' => 'Klien meminta jadwal pelatihan tambahan.',
            'activity_date' => now()->subDay()->toDateString(),
            'status' => RetentionStatus::TindakLanjut->value,
            'next_follow_up_at' => now()->addDay()->toDateString(),
        ]);

        $this->get('/retentions')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Retentions/Index')
                ->has('activities.data', 2)
                ->where('activities.data.0.id', $followUp->id)
                ->where('activities.data.0.activity_type', 'check_in')
                ->where('activities.data.1.id', $done->id)
                ->where('counts.all', 2)
                ->where('counts.follow_up', 1)
                ->where('counts.done', 1)
                ->has('companies', 1)
                ->where('companies.0.id', $company->id)
                ->where('companies.0.projects.0.id', $project->id)
                ->has('activityTypes', 5)
                ->has('statuses', 2));

        $this->get('/retentions?tab=follow_up')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('activities.data', 1)
                ->where('activities.data.0.id', $followUp->id)
                ->where('filters.tab', 'follow_up'));

        $this->get('/retentions?tab=done')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('activities.data', 1)
                ->where('activities.data.0.id', $done->id));

        $this->get('/retentions?activity_type=monitoring')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('activities.data', 1)
                ->where('activities.data.0.id', $done->id));

        $this->get('/retentions?q=pelatihan')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('activities.data', 1)
                ->where('activities.data.0.id', $followUp->id));

        $this->get("/retentions?company_id={$company->id}&project_id={$project->id}&create=1")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('openCreate', true)
                ->where('preselectedCompanyId', $company->id)
                ->where('preselectedProjectId', $project->id));

        $this->assertNotSame($activeCompany->id, $company->id);
    }

    public function test_activity_can_be_created_updated_and_deleted(): void
    {
        [$company, $project] = $this->makeRetensiCompanyWithProject();

        $this->from('/retentions')
            ->post('/retentions', [
                'company_id' => $company->id,
                'project_id' => $project->id,
                'activity_type' => RetentionActivityType::Monitoring->value,
                'title' => 'Monitoring performa website',
                'notes' => 'Server stabil dan tidak ada error.',
                'activity_date' => now()->toDateString(),
                'status' => RetentionStatus::Selesai->value,
                'next_follow_up_at' => null,
            ])
            ->assertRedirect('/retentions');

        $activity = RetentionActivity::query()->firstOrFail();
        $this->assertSame($company->id, $activity->company_id);
        $this->assertSame($project->id, $activity->project_id);
        $this->assertSame($this->user->id, $activity->handled_by);
        $this->assertSame(RetentionActivityType::Monitoring, $activity->activity_type);
        $this->assertSame(RetentionStatus::Selesai, $activity->status);
        $this->assertNull($activity->next_follow_up_at);

        $this->put("/retentions/{$activity->id}", [
            'company_id' => $company->id,
            'project_id' => $project->id,
            'activity_type' => RetentionActivityType::BugFix->value,
            'title' => 'Perbaikan tombol WhatsApp',
            'notes' => 'Perlu verifikasi ulang setelah deploy.',
            'activity_date' => now()->toDateString(),
            'status' => RetentionStatus::TindakLanjut->value,
            'next_follow_up_at' => now()->addDays(2)->toDateString(),
        ])->assertRedirect();

        $activity->refresh();
        $this->assertSame(RetentionActivityType::BugFix, $activity->activity_type);
        $this->assertSame(RetentionStatus::TindakLanjut, $activity->status);
        $this->assertSame(now()->addDays(2)->toDateString(), $activity->next_follow_up_at?->toDateString());

        $this->put("/retentions/{$activity->id}", [
            'company_id' => $company->id,
            'project_id' => null,
            'activity_type' => RetentionActivityType::Other->value,
            'title' => 'Selesai diverifikasi',
            'activity_date' => now()->toDateString(),
            'status' => RetentionStatus::Selesai->value,
            'next_follow_up_at' => null,
        ])->assertRedirect();

        $activity->refresh();
        $this->assertNull($activity->project_id);
        $this->assertSame(RetentionStatus::Selesai, $activity->status);
        $this->assertNull($activity->next_follow_up_at);

        $this->delete("/retentions/{$activity->id}")->assertRedirect();
        $this->assertSoftDeleted($activity);
    }

    public function test_activity_validation_enforces_retensi_project_and_follow_up_rules(): void
    {
        $activeCompany = Company::factory()->create([
            'status' => CompanyStatus::Aktif->value,
        ]);
        $activeProject = Project::factory()->create(['company_id' => $activeCompany->id]);
        [$retensiCompany] = $this->makeRetensiCompanyWithProject();
        [$otherRetensiCompany, $otherProject] = $this->makeRetensiCompanyWithProject();

        $this->from('/retentions')
            ->post('/retentions', [
                'company_id' => $activeCompany->id,
                'project_id' => $activeProject->id,
                'activity_type' => RetentionActivityType::Monitoring->value,
                'title' => 'Monitoring',
                'activity_date' => now()->toDateString(),
                'status' => RetentionStatus::Selesai->value,
            ])
            ->assertSessionHasErrors('company_id');

        $this->from('/retentions')
            ->post('/retentions', [
                'company_id' => $retensiCompany->id,
                'project_id' => $otherProject->id,
                'activity_type' => RetentionActivityType::Monitoring->value,
                'title' => 'Monitoring',
                'activity_date' => now()->toDateString(),
                'status' => RetentionStatus::Selesai->value,
            ])
            ->assertSessionHasErrors('project_id');

        $this->from('/retentions')
            ->post('/retentions', [
                'company_id' => $retensiCompany->id,
                'activity_type' => RetentionActivityType::CheckIn->value,
                'title' => 'Check-in',
                'activity_date' => now()->toDateString(),
                'status' => RetentionStatus::TindakLanjut->value,
                'next_follow_up_at' => null,
            ])
            ->assertSessionHasErrors('next_follow_up_at');

        $this->from('/retentions')
            ->post('/retentions', [
                'company_id' => $retensiCompany->id,
                'activity_type' => RetentionActivityType::CheckIn->value,
                'title' => 'Check-in',
                'activity_date' => now()->toDateString(),
                'status' => RetentionStatus::TindakLanjut->value,
                'next_follow_up_at' => now()->subDay()->toDateString(),
            ])
            ->assertSessionHasErrors('next_follow_up_at');

        $this->from('/retentions')
            ->post('/retentions', [
                'company_id' => $retensiCompany->id,
                'activity_type' => 'invalid_type',
                'title' => '',
                'activity_date' => 'not-a-date',
                'status' => 'invalid_status',
            ])
            ->assertSessionHasErrors(['activity_type', 'title', 'activity_date', 'status']);

        $this->assertDatabaseCount('retention_activities', 0);
        $this->assertNotSame($retensiCompany->id, $otherRetensiCompany->id);
    }

    public function test_company_and_project_details_include_retention_activities(): void
    {
        [$company, $project] = $this->makeRetensiCompanyWithProject();
        RetentionActivity::factory()->forProject($project)->create([
            'title' => 'Monitoring keamanan berkala',
            'status' => RetentionStatus::TindakLanjut->value,
            'next_follow_up_at' => now()->addDays(3)->toDateString(),
        ]);

        $this->get("/clients/{$company->id}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Clients/Show')
                ->has('retentionActivities', 1)
                ->where('retentionActivities.0.title', 'Monitoring keamanan berkala')
                ->has('retentionCompanies', 1)
                ->has('retentionTypes', 5)
                ->has('retentionStatuses', 2)
                ->where('retentionStoreUrl', route('retentions.store')));

        $this->get("/projects/{$project->id}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Projects/Show')
                ->has('retentionActivities', 1)
                ->where('retentionActivities.0.title', 'Monitoring keamanan berkala')
                ->has('retentionCompanies', 1)
                ->has('retentionTypes', 5)
                ->has('retentionStatuses', 2));
    }

    public function test_dashboard_and_notifications_show_retention_summary_and_reminders(): void
    {
        [$company, $project] = $this->makeRetensiCompanyWithProject();
        Project::factory()->create(['company_id' => $company->id]);

        RetentionActivity::factory()->forProject($project)->create([
            'title' => 'Tindak lanjut terlambat',
            'activity_date' => now()->subDays(3)->toDateString(),
            'status' => RetentionStatus::TindakLanjut->value,
            'next_follow_up_at' => now()->subDay()->toDateString(),
        ]);
        RetentionActivity::factory()->forProject($project)->create([
            'title' => 'Tindak lanjut hari ini',
            'activity_date' => now()->subDay()->toDateString(),
            'status' => RetentionStatus::TindakLanjut->value,
            'next_follow_up_at' => now()->toDateString(),
        ]);
        RetentionActivity::factory()->forProject($project)->create([
            'title' => 'Tindak lanjut mendatang',
            'status' => RetentionStatus::TindakLanjut->value,
            'next_follow_up_at' => now()->addDays(2)->toDateString(),
        ]);
        RetentionActivity::factory()->forProject($project)->create([
            'title' => 'Aktivitas selesai',
            'status' => RetentionStatus::Selesai->value,
        ]);

        $this->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard')
                ->where('retentionSummary.clients', 1)
                ->where('retentionSummary.projects', 2)
                ->where('retentionSummary.follow_ups', 3)
                ->where('retentionSummary.overdue', 1)
                ->has('retentionFollowUps', 3)
                ->where('retentionFollowUps.0.title', 'Tindak lanjut terlambat')
                ->where('retentionFollowUps.0.is_overdue', true)
                ->where('retentionFollowUps.1.title', 'Tindak lanjut hari ini')
                ->where('retentionFollowUps.1.is_due_today', true));

        $this->get('/notifications')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Notifications/Index')
                ->has('notifications', 2)
                ->where('summary.total', 2)
                ->where('summary.danger', 1)
                ->where('summary.warning', 1)
                ->where('notifications.0.type', 'retention')
                ->where('notifications.0.severity', 'danger')
                ->where('notifications.1.type', 'retention')
                ->where('notifications.1.severity', 'warning'));

        $this->get('/notifications')
            ->assertInertia(fn (Assert $page) => $page
                ->where('notifications.0.title', __('notifications.items.retention_follow_up_overdue', [
                    'company' => $company->name,
                ])));
    }

    public function test_guest_cannot_access_retention_pages(): void
    {
        [$company, $project] = $this->makeRetensiCompanyWithProject();
        $activity = RetentionActivity::factory()->forProject($project)->create();
        auth()->logout();

        $this->get('/retentions')->assertRedirect(route('login'));
        $this->post('/retentions', [
            'company_id' => $company->id,
            'activity_type' => RetentionActivityType::Monitoring->value,
            'title' => 'Monitoring',
            'activity_date' => now()->toDateString(),
            'status' => RetentionStatus::Selesai->value,
        ])->assertRedirect(route('login'));
        $this->put("/retentions/{$activity->id}", [])->assertRedirect(route('login'));
        $this->delete("/retentions/{$activity->id}")->assertRedirect(route('login'));
    }

    /**
     * @return array{0: Company, 1: Project}
     */
    private function makeRetensiCompanyWithProject(): array
    {
        $company = Company::factory()->create([
            'status' => CompanyStatus::Retensi->value,
        ]);
        $project = Project::factory()->create(['company_id' => $company->id]);

        return [$company, $project];
    }
}
