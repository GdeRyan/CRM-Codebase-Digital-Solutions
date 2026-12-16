<?php

namespace Tests\Unit;

use App\Enums\CompanyStatus;
use App\Models\Company;
use App\Models\Project;
use App\Models\Source;
use App\Services\ClientExportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClientExportServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_summary_counts_filtered_companies_and_projects(): void
    {
        $source = Source::factory()->create();
        $company = Company::factory()->create([
            'source_id' => $source->id,
            'status' => CompanyStatus::Baru->value,
        ]);
        Project::factory()->count(2)->create(['company_id' => $company->id]);
        Company::factory()->create(['status' => CompanyStatus::FollowUp->value]);

        $service = new ClientExportService;

        $this->assertSame(
            [
                'companies' => 1,
                'projects' => 2,
                'proposals' => 0,
                'contracts' => 0,
                'invoices' => 0,
                'payments' => 0,
                'total' => 3,
            ],
            $service->summary(['status' => CompanyStatus::Baru->value]),
        );
    }

    public function test_build_creates_all_document_sheets(): void
    {
        $company = Company::factory()->create();
        Project::factory()->create(['company_id' => $company->id]);

        $spreadsheet = (new ClientExportService)->build([]);

        $this->assertSame(
            [
                __('exports.sheets.companies'),
                __('exports.sheets.projects'),
                __('exports.sheets.proposals'),
                __('exports.sheets.contracts'),
                __('exports.sheets.invoices'),
                __('exports.sheets.payments'),
            ],
            $spreadsheet->getSheetNames(),
        );
    }
}
