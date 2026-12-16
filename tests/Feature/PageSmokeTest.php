<?php

namespace Tests\Feature;

use App\Enums\CompanyStatus;
use App\Models\Company;
use App\Models\CompanyPic;
use App\Models\Contract;
use App\Models\Milestone;
use App\Models\Payment;
use App\Models\Project;
use App\Models\Source;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PageSmokeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->actingAs(User::factory()->create());
    }

    public function test_main_pages_can_be_opened(): void
    {
        $source = Source::factory()->create();
        $company = Company::factory()->create([
            'source_id' => $source->id,
            'status' => CompanyStatus::FollowUp->value,
        ]);
        CompanyPic::factory()->primary()->create(['company_id' => $company->id]);
        $project = Project::factory()->create(['company_id' => $company->id]);
        $contract = Contract::factory()->create([
            'company_id' => $company->id,
            'project_id' => $project->id,
        ]);
        Milestone::factory()->forContract($contract)->create();
        Payment::factory()->create(['contract_id' => $contract->id]);

        $pages = [
            '/dashboard',
            '/pipeline',
            '/notifications',
            '/clients',
            '/clients/create',
            '/clients/'.$company->id,
            '/clients/'.$company->id.'/edit',
            '/projects',
            '/projects?create=1',
            '/projects/'.$project->id,
            '/follow-ups',
            '/follow-ups?create=1',
            '/follow-ups?tab=overdue',
            '/follow-ups?tab=upcoming',
            '/follow-ups?tab=history',
            '/proposals',
            '/proposals?create=1',
            '/contracts',
            '/contracts?create=1',
            '/contracts/'.$contract->id,
            '/payments',
            '/payments?create=1',
            '/invoices',
            '/invoices?create=1',
            '/documents',
            '/retentions',
            '/retentions?create=1',
            '/retentions?tab=follow_up',
            '/retentions?tab=done',
            '/exports',
            '/settings',
            '/settings?tab=password',
            '/settings?tab=sources',
            '/settings?tab=complexity-rates',
            '/settings?tab=whatsapp-templates',
            '/settings?tab=preferences',
            '/403',
            '/404',
        ];

        foreach ($pages as $page) {
            $this->get($page)->assertOk();
        }
    }
}
