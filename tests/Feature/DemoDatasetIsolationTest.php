<?php

namespace Tests\Feature;

use App\Enums\CompanyStatus;
use App\Enums\CompanyStatusTrigger;
use App\Models\Company;
use App\Models\CompanyPic;
use App\Models\Contract;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Project;
use App\Models\ProjectFeature;
use App\Models\Proposal;
use App\Models\RetentionActivity;
use App\Models\Source;
use App\Models\User;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoDatasetIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_real_and_demo_datasets_are_isolated_for_company_resources(): void
    {
        $real = User::factory()->create();
        $demo = User::factory()->demo()->create();

        $realCompany = Company::factory()->create(['name' => 'PT Nyata', 'is_demo' => false]);
        $realPic = CompanyPic::factory()->primary()->create([
            'company_id' => $realCompany->id,
            'is_demo' => false,
        ]);
        $realProject = Project::factory()->create([
            'company_id' => $realCompany->id,
            'is_demo' => false,
        ]);

        $demoCompany = Company::factory()->create(['name' => 'PT Demo', 'is_demo' => true]);
        $demoPic = CompanyPic::factory()->primary()->create([
            'company_id' => $demoCompany->id,
            'is_demo' => true,
        ]);
        $demoProject = Project::factory()->create([
            'company_id' => $demoCompany->id,
            'is_demo' => true,
        ]);

        $this->actingAs($real)
            ->get('/clients')
            ->assertInertia(fn ($page) => $page
                ->has('companies.data', 1)
                ->where('companies.data.0.id', $realCompany->id));

        $this->actingAs($real)->get("/clients/{$demoCompany->id}")->assertNotFound();
        $this->actingAs($real)->get("/projects/{$demoProject->id}")->assertNotFound();
        $this->actingAs($real)->put("/pics/{$demoPic->id}", [
            'name' => 'Ditolak',
            'position' => 'X',
            'phone' => '08123456789',
            'email' => 'x@example.test',
        ])->assertNotFound();

        $this->actingAs($demo)
            ->get('/clients')
            ->assertInertia(fn ($page) => $page
                ->has('companies.data', 1)
                ->where('companies.data.0.id', $demoCompany->id));

        $this->actingAs($demo)->get("/clients/{$realCompany->id}")->assertNotFound();
        $this->actingAs($demo)->get("/projects/{$realProject->id}")->assertNotFound();
        $this->actingAs($demo)->put("/pics/{$realPic->id}", [
            'name' => 'Ditolak',
            'position' => 'X',
            'phone' => '08123456789',
            'email' => 'x@example.test',
        ])->assertNotFound();
    }

    public function test_auto_created_status_log_and_project_follow_dataset_of_user(): void
    {
        $demo = User::factory()->demo()->create();
        $source = Source::factory()->create();

        $this->actingAs($demo)->post('/clients', [
            'name' => 'PT Demo Baru',
            'sector' => 'Teknologi',
            'address' => 'Jakarta',
            'phone' => '081234567890',
            'email' => 'demo-baru@example.test',
            'source_id' => $source->id,
            'pic_name' => 'PIC Demo',
            'pic_position' => 'Manager',
            'pic_phone' => '081298765432',
            'pic_email' => 'pic-demo@example.test',
        ])->assertRedirect(route('clients.index'));

        $company = Company::withoutGlobalScopes()->where('name', 'PT Demo Baru')->firstOrFail();
        $this->assertTrue($company->is_demo);
        $this->assertDatabaseHas('company_status_logs', [
            'company_id' => $company->id,
            'is_demo' => true,
        ]);
        $this->assertDatabaseHas('company_pics', [
            'company_id' => $company->id,
            'is_demo' => true,
        ]);

        $this->actingAs($demo)->post('/projects', [
            'company_id' => $company->id,
            'name' => 'Proyek Demo',
            'service_type' => 'website',
            'deadline' => now()->addMonth()->toDateString(),
        ])->assertRedirect(route('projects.index'));

        $this->assertDatabaseHas('projects', [
            'company_id' => $company->id,
            'is_demo' => true,
        ]);
        $this->assertDatabaseHas('company_status_logs', [
            'company_id' => $company->id,
            'to_status' => CompanyStatus::FollowUp->value,
            'trigger_source' => CompanyStatusTrigger::ProjectCreated->value,
            'is_demo' => true,
        ]);

        $this->from('/follow-ups')->post('/follow-ups', [
            'company_id' => $company->id,
            'trigger_mode' => 'outbound',
            'topic_type' => 'negosiasi',
            'scheduled_at' => now()->addDay()->format('Y-m-d H:i:s'),
            'status' => 'pending',
        ])->assertRedirect('/follow-ups');

        $this->assertDatabaseHas('follow_ups', [
            'company_id' => $company->id,
            'is_demo' => true,
            'stage_no' => 1,
        ]);
    }

    public function test_demo_seeder_creates_separated_demo_data(): void
    {
        $real = User::factory()->create();
        $realCompany = Company::factory()->create(['name' => 'PT Asli', 'is_demo' => false]);

        $this->seed(DemoDataSeeder::class);

        $this->assertDatabaseHas('users', [
            'email' => DemoDataSeeder::DEMO_EMAIL,
            'is_demo' => true,
        ]);
        $this->assertGreaterThan(0, Company::withoutGlobalScopes()->where('is_demo', true)->count());
        $this->assertGreaterThan(0, Project::withoutGlobalScopes()->where('is_demo', true)->count());
        $this->assertGreaterThan(0, Proposal::withoutGlobalScopes()->where('is_demo', true)->count());
        $this->assertGreaterThan(0, Contract::withoutGlobalScopes()->where('is_demo', true)->count());
        $this->assertGreaterThan(0, Payment::withoutGlobalScopes()->where('is_demo', true)->count());
        $this->assertGreaterThan(0, Invoice::withoutGlobalScopes()->where('is_demo', true)->count());
        $this->assertGreaterThan(0, ProjectFeature::withoutGlobalScopes()->where('is_demo', true)->count());
        $this->assertGreaterThan(0, RetentionActivity::withoutGlobalScopes()->where('is_demo', true)->count());
        $this->assertSame(
            0,
            Company::withoutGlobalScopes()->where('is_demo', true)->where('name', 'PT Asli')->count(),
        );

        $this->actingAs($real)
            ->get('/clients')
            ->assertInertia(fn ($page) => $page
                ->has('companies.data', 1)
                ->where('companies.data.0.id', $realCompany->id));
    }
}
