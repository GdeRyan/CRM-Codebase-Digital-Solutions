<?php

namespace Tests\Feature;

use App\Enums\CompanyStatus;
use App\Enums\ContractStatus;
use App\Enums\ProjectOutcome;
use App\Models\Company;
use App\Models\ComplexityRate;
use App\Models\Contract;
use App\Models\Project;
use App\Models\ProjectFeature;
use App\Models\Source;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DashboardAnalyticsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->actingAs(User::factory()->create());
    }

    public function test_dashboard_computes_pipeline_analytics_and_source_analysis(): void
    {
        $sourceA = Source::factory()->create(['name' => 'Referral', 'sort_order' => 1]);
        $sourceB = Source::factory()->create(['name' => 'Iklan', 'sort_order' => 2]);
        $rate = ComplexityRate::factory()->create(['default_cost' => 3000000]);

        $companyProposal = Company::factory()->create([
            'source_id' => $sourceA->id,
            'status' => CompanyStatus::Proposal->value,
        ]);
        $companyAktif = Company::factory()->create([
            'source_id' => $sourceA->id,
            'status' => CompanyStatus::Aktif->value,
        ]);
        $companyFollowUp = Company::factory()->create([
            'source_id' => $sourceB->id,
            'status' => CompanyStatus::FollowUp->value,
        ]);

        $projectProposal = Project::factory()->create([
            'company_id' => $companyProposal->id,
            'deadline' => now()->addWeeks(6)->toDateString(),
        ]);
        $projectFollowUp = Project::factory()->create([
            'company_id' => $companyFollowUp->id,
            'deadline' => now()->addWeeks(6)->toDateString(),
        ]);
        $projectDeal = Project::factory()->withOutcome(ProjectOutcome::Deal)->create([
            'company_id' => $companyAktif->id,
            'deadline' => now()->addWeeks(6)->toDateString(),
        ]);
        Project::factory()->withOutcome(ProjectOutcome::Lost)->create([
            'company_id' => $companyAktif->id,
            'deadline' => now()->addWeeks(6)->toDateString(),
        ]);

        ProjectFeature::factory()->create([
            'project_id' => $projectProposal->id,
            'complexity_rate_id' => $rate->id,
            'feature_cost' => 3000000,
        ]);
        ProjectFeature::factory()->create([
            'project_id' => $projectFollowUp->id,
            'complexity_rate_id' => $rate->id,
            'feature_cost' => 2000000,
        ]);
        ProjectFeature::factory()->create([
            'project_id' => $projectDeal->id,
            'complexity_rate_id' => $rate->id,
            'feature_cost' => 10000000,
        ]);

        Contract::factory()->create([
            'company_id' => $companyAktif->id,
            'project_id' => $projectDeal->id,
            'base_contract_value' => 5000000,
            'status' => ContractStatus::Aktif->value,
        ]);
        Contract::factory()->create([
            'company_id' => $companyProposal->id,
            'project_id' => $projectProposal->id,
            'base_contract_value' => 9000000,
            'status' => ContractStatus::Draft->value,
        ]);

        $this->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard')
                ->where('analytics.pipeline_value', 5000000)
                ->where('analytics.weighted_pipeline_value', 2500000)
                ->where('analytics.deals_total', 1)
                ->where('analytics.lost_total', 1)
                ->where('analytics.win_rate', 50)
                ->where('analytics.active_contract_value', 5000000)
                ->has('sourceAnalysis', 2)
                ->where('sourceAnalysis.0.name', 'Referral')
                ->where('sourceAnalysis.0.companies_count', 2)
                ->where('sourceAnalysis.0.deal_count', 1)
                ->where('sourceAnalysis.0.contract_value', 5000000)
                ->where('sourceAnalysis.1.name', 'Iklan')
                ->where('sourceAnalysis.1.companies_count', 1));
    }

    public function test_guest_cannot_access_analytics_pages(): void
    {
        auth()->logout();

        $this->get('/dashboard')->assertRedirect(route('login'));
        $this->get('/notifications')->assertRedirect(route('login'));
    }
}
