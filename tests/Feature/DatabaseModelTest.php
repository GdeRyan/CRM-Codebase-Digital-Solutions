<?php

namespace Tests\Feature;

use App\Enums\CompanyStatus;
use App\Enums\CompanyStatusTrigger;
use App\Enums\ProjectOutcome;
use App\Enums\ServiceType;
use App\Models\Company;
use App\Models\CompanyPic;
use App\Models\CompanyStatusLog;
use App\Models\Project;
use App\Models\Source;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DatabaseModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_company_relations(): void
    {
        $source = Source::factory()->create();
        $company = Company::factory()->create([
            'source_id' => $source->id,
            'status' => CompanyStatus::Baru,
        ]);
        $primary = CompanyPic::factory()->primary()->create(['company_id' => $company->id]);
        CompanyPic::factory()->create(['company_id' => $company->id]);
        $project = Project::factory()->create(['company_id' => $company->id]);
        $log = CompanyStatusLog::create([
            'company_id' => $company->id,
            'from_status' => null,
            'to_status' => CompanyStatus::Baru->value,
            'trigger_source' => CompanyStatusTrigger::InitialCreate->value,
            'changed_at' => now(),
        ]);

        $company->refresh();

        $this->assertCount(2, $company->pics);
        $this->assertTrue($company->primaryPic->is($primary));
        $this->assertTrue($company->source->is($source));
        $this->assertTrue($company->projects->first()->is($project));
        $this->assertTrue($company->statusLogs->first()->is($log));
        $this->assertSame(CompanyStatus::Baru, $company->status);
    }

    public function test_project_relations_and_final_outcome_cast(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->create([
            'name' => 'Portal Berita',
            'service_type' => ServiceType::Website->value,
            'final_outcome' => ProjectOutcome::Deal->value,
            'created_by' => $user->id,
        ]);

        $this->assertInstanceOf(Company::class, $project->company);
        $this->assertTrue($project->creator->is($user));
        $this->assertSame(ServiceType::Website, $project->service_type);
        $this->assertSame(ProjectOutcome::Deal, $project->final_outcome);
    }

    public function test_soft_deletes_hide_records(): void
    {
        $company = Company::factory()->create();
        $pic = CompanyPic::factory()->create(['company_id' => $company->id]);
        $project = Project::factory()->create(['company_id' => $company->id]);

        $company->delete();
        $pic->delete();
        $project->delete();

        $this->assertNull(Company::find($company->id));
        $this->assertNotNull(Company::withTrashed()->find($company->id));
        $this->assertNull(CompanyPic::find($pic->id));
        $this->assertNull(Project::find($project->id));
    }

    public function test_source_has_many_companies(): void
    {
        $source = Source::factory()->create();
        Company::factory()->create(['source_id' => $source->id]);

        $this->assertCount(1, $source->companies);
    }
}
