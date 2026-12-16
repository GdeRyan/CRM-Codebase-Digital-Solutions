<?php

namespace Tests\Feature;

use App\Enums\CompanyStatus;
use App\Enums\CompanyStatusTrigger;
use App\Enums\ProjectOutcome;
use App\Enums\ServiceType;
use App\Models\Company;
use App\Models\CompanyStatusLog;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ProjectTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->actingAs(User::factory()->create());
    }

    public function test_project_index_can_be_rendered(): void
    {
        Project::factory()->count(2)->create();

        $this->get('/projects')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Projects/Index')
                ->has('projects.data', 2)
                ->has('companies')
                ->has('statuses', 5)
                ->has('serviceTypes')
                ->where('openCreate', false));
    }

    public function test_project_index_can_open_create_dialog_from_client(): void
    {
        $company = Company::factory()->create();

        $this->get('/projects?company_id='.$company->id.'&create=1')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Projects/Index')
                ->where('openCreate', true)
                ->where('preselectedCompanyId', $company->id));
    }

    public function test_project_create_route_redirects_to_index_dialog(): void
    {
        $this->get('/projects/create')
            ->assertRedirect(route('projects.index', ['create' => 1]));
    }

    public function test_project_can_be_created_and_changes_new_company_status_to_follow_up(): void
    {
        $company = Company::factory()->create(['status' => CompanyStatus::Baru->value]);

        $response = $this->post('/projects', [
            'company_id' => $company->id,
            'name' => 'Website Company Profile',
            'description' => 'Deskripsi proyek.',
            'service_type' => ServiceType::Website->value,
            'deadline' => now()->addMonth()->toDateString(),
            'problem_solved' => 'Masalah lama.',
            'required_features' => 'Fitur utama.',
            'business_rules' => 'Aturan bisnis.',
        ]);

        $project = Project::firstOrFail();

        $response
            ->assertRedirect(route('projects.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('projects', [
            'id' => $project->id,
            'company_id' => $company->id,
            'name' => 'Website Company Profile',
            'service_type' => ServiceType::Website->value,
            'final_outcome' => null,
            'problem_solved' => 'Masalah lama.',
            'required_features' => 'Fitur utama.',
            'business_rules' => 'Aturan bisnis.',
        ]);

        $this->assertSame(CompanyStatus::FollowUp, $company->fresh()->status);

        $this->assertDatabaseHas('company_status_logs', [
            'company_id' => $company->id,
            'from_status' => CompanyStatus::Baru->value,
            'to_status' => CompanyStatus::FollowUp->value,
            'trigger_source' => CompanyStatusTrigger::ProjectCreated->value,
        ]);
    }

    public function test_second_project_does_not_duplicate_company_status_log(): void
    {
        $company = Company::factory()->create(['status' => CompanyStatus::FollowUp->value]);
        CompanyStatusLog::create([
            'company_id' => $company->id,
            'from_status' => CompanyStatus::Baru->value,
            'to_status' => CompanyStatus::FollowUp->value,
            'trigger_source' => CompanyStatusTrigger::ProjectCreated->value,
            'changed_at' => now(),
        ]);

        $this->post('/projects', [
            'company_id' => $company->id,
            'name' => 'Landing Page',
            'service_type' => ServiceType::LandingPage->value,
            'deadline' => now()->addWeeks(2)->toDateString(),
        ])->assertRedirect(route('projects.index'));

        $this->assertSame(1, CompanyStatusLog::where('company_id', $company->id)->count());
        $this->assertSame(CompanyStatus::FollowUp, $company->fresh()->status);
    }

    public function test_project_validation_fails_for_invalid_input(): void
    {
        $this->post('/projects', [])
            ->assertSessionHasErrors(['company_id', 'name', 'service_type', 'deadline']);

        $company = Company::factory()->create();

        $this->post('/projects', [
            'company_id' => $company->id,
            'name' => 'Proyek',
            'service_type' => 'tidak-ada',
            'deadline' => 'bukan-tanggal',
        ])->assertSessionHasErrors(['service_type', 'deadline']);
    }

    public function test_project_detail_can_be_rendered_with_client_status_history(): void
    {
        $company = Company::factory()->create(['status' => CompanyStatus::Aktif->value]);
        CompanyStatusLog::create([
            'company_id' => $company->id,
            'from_status' => null,
            'to_status' => CompanyStatus::Baru->value,
            'trigger_source' => CompanyStatusTrigger::InitialCreate->value,
            'changed_at' => now()->subDay(),
        ]);
        CompanyStatusLog::create([
            'company_id' => $company->id,
            'from_status' => CompanyStatus::Baru->value,
            'to_status' => CompanyStatus::Aktif->value,
            'trigger_source' => CompanyStatusTrigger::PaymentVerified->value,
            'changed_at' => now(),
        ]);
        $project = Project::factory()->create([
            'company_id' => $company->id,
            'final_outcome' => ProjectOutcome::Deal->value,
        ]);

        $this->get("/projects/{$project->id}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Projects/Show')
                ->has('project')
                ->has('company')
                ->has('histories', 2)
                ->where('project.final_outcome', ProjectOutcome::Deal->value)
                ->where('company.status', CompanyStatus::Aktif->value));
    }

    public function test_project_index_can_be_filtered_by_client_status_and_searched(): void
    {
        $companyA = Company::factory()->create([
            'name' => 'PT Alpha',
            'status' => CompanyStatus::Baru->value,
        ]);
        $companyB = Company::factory()->create([
            'name' => 'PT Beta',
            'status' => CompanyStatus::Proposal->value,
        ]);

        $projectA = Project::factory()->create([
            'company_id' => $companyA->id,
            'name' => 'Website Alpha',
        ]);
        Project::factory()->create([
            'company_id' => $companyB->id,
            'name' => 'Aplikasi Beta',
        ]);

        $this->get('/projects?q=Alpha')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('projects.data', 1)
                ->where('projects.data.0.id', $projectA->id));

        $this->get('/projects?status=proposal&company_id='.$companyB->id)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('projects.data', 1)
                ->where('projects.data.0.name', 'Aplikasi Beta'));
    }

    public function test_guest_cannot_access_projects(): void
    {
        auth()->logout();

        $this->get('/projects')->assertRedirect(route('login'));
        $this->post('/projects', [])->assertRedirect(route('login'));
    }
}
