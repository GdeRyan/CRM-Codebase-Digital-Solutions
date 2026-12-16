<?php

namespace Tests\Feature;

use App\Enums\CompanyStatus;
use App\Enums\ContractStatus;
use App\Enums\InvoiceStatus;
use App\Enums\PaymentType;
use App\Enums\PaymentVerificationStatus;
use App\Enums\ProposalStatus;
use App\Models\Company;
use App\Models\CompanyPic;
use App\Models\Contract;
use App\Models\Invoice;
use App\Models\Milestone;
use App\Models\Payment;
use App\Models\Project;
use App\Models\Proposal;
use App\Models\Source;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class ExportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->actingAs(User::factory()->create());
    }

    public function test_export_page_can_be_rendered(): void
    {
        $this->get('/exports')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Exports/Index')
                ->has('summary')
                ->has('filters')
                ->has('statuses')
                ->has('sources')
                ->has('exportUrl')
                ->has('filename'));
    }

    public function test_export_can_be_downloaded_with_all_six_sheets(): void
    {
        [$company, $project, $contract, $milestone] = $this->makeExportDataset();

        Proposal::factory()->create([
            'project_id' => $project->id,
            'version_label' => 'v1.0',
            'snapshot_total_cost' => 15000000,
            'status' => ProposalStatus::Sent->value,
        ]);
        Payment::factory()->create([
            'contract_id' => $contract->id,
            'milestone_id' => $milestone->id,
            'payment_type' => PaymentType::Dp->value,
            'amount' => 10000000,
            'verification_status' => PaymentVerificationStatus::Pending->value,
        ]);
        $invoice = Invoice::factory()->create([
            'contract_id' => $contract->id,
            'milestone_id' => $milestone->id,
            'invoice_number' => 'INV/2026/0001',
            'issue_date' => now()->toDateString(),
            'due_date' => now()->addDays(7)->toDateString(),
            'amount' => 10000000,
            'status' => InvoiceStatus::Terkirim->value,
            'notes' => 'Invoice uji export',
        ]);

        $response = $this->get('/exports/clients');

        $response->assertOk();
        $this->assertStringContainsString(
            'spreadsheetml.sheet',
            (string) $response->headers->get('content-type'),
        );

        $path = $response->baseResponse->getFile()->getPathname();
        $spreadsheet = IOFactory::load($path);

        $this->assertSame([
            __('exports.sheets.companies'),
            __('exports.sheets.projects'),
            __('exports.sheets.proposals'),
            __('exports.sheets.contracts'),
            __('exports.sheets.invoices'),
            __('exports.sheets.payments'),
        ], $spreadsheet->getSheetNames());

        $companySheet = $spreadsheet->getSheetByName(__('exports.sheets.companies'));
        $this->assertSame('PT Export Test', $companySheet->getCell('B2')->getValue());
        $this->assertSame('Rina', $companySheet->getCell('J2')->getValue());

        $projectSheet = $spreadsheet->getSheetByName(__('exports.sheets.projects'));
        $this->assertSame('Proyek Export', $projectSheet->getCell('B2')->getValue());

        $proposalSheet = $spreadsheet->getSheetByName(__('exports.sheets.proposals'));
        $this->assertSame('v1.0', $proposalSheet->getCell('B2')->getValue());
        $this->assertSame('Proyek Export', $proposalSheet->getCell('C2')->getValue());
        $this->assertSame('PT Export Test', $proposalSheet->getCell('D2')->getValue());
        $this->assertEquals(15000000, $proposalSheet->getCell('F2')->getValue());

        $contractSheet = $spreadsheet->getSheetByName(__('exports.sheets.contracts'));
        $this->assertSame($contract->contract_number, $contractSheet->getCell('B2')->getValue());
        $this->assertSame('Proyek Export', $contractSheet->getCell('C2')->getValue());
        $this->assertSame('PT Export Test', $contractSheet->getCell('D2')->getValue());
        $this->assertEquals(25000000, $contractSheet->getCell('E2')->getValue());
        $this->assertSame(__('enums.contract_status.'.ContractStatus::Draft->value), $contractSheet->getCell('F2')->getValue());

        $invoiceSheet = $spreadsheet->getSheetByName(__('exports.sheets.invoices'));
        $this->assertSame('INV/2026/0001', $invoiceSheet->getCell('B2')->getValue());
        $this->assertSame($contract->contract_number, $invoiceSheet->getCell('C2')->getValue());
        $this->assertSame('DP 50%', $invoiceSheet->getCell('F2')->getValue());
        $this->assertEquals(10000000, $invoiceSheet->getCell('I2')->getValue());
        $this->assertSame($invoice->effectiveStatus()->label(), $invoiceSheet->getCell('J2')->getValue());
        $this->assertSame('Invoice uji export', $invoiceSheet->getCell('K2')->getValue());

        $paymentSheet = $spreadsheet->getSheetByName(__('exports.sheets.payments'));
        $this->assertSame($contract->contract_number, $paymentSheet->getCell('B2')->getValue());
        $this->assertSame('DP 50%', $paymentSheet->getCell('E2')->getValue());
        $this->assertSame(PaymentType::Dp->label(), $paymentSheet->getCell('F2')->getValue());
        $this->assertEquals(10000000, $paymentSheet->getCell('G2')->getValue());
        $this->assertSame(PaymentVerificationStatus::Pending->label(), $paymentSheet->getCell('H2')->getValue());
    }

    public function test_export_summary_respects_filters_for_all_sheets(): void
    {
        $source = Source::factory()->create();
        $otherSource = Source::factory()->create();

        $company = Company::factory()->create([
            'source_id' => $source->id,
            'status' => CompanyStatus::FollowUp->value,
        ]);
        $project = Project::factory()->create(['company_id' => $company->id]);
        $contract = Contract::factory()->create([
            'company_id' => $company->id,
            'project_id' => $project->id,
        ]);
        $milestone = Milestone::factory()->forContract($contract)->create();
        Proposal::factory()->create(['project_id' => $project->id]);
        Invoice::factory()->create(['contract_id' => $contract->id]);
        Payment::factory()->create([
            'contract_id' => $contract->id,
            'milestone_id' => $milestone->id,
        ]);

        $otherCompany = Company::factory()->create([
            'source_id' => $otherSource->id,
            'status' => CompanyStatus::Baru->value,
        ]);
        $otherProject = Project::factory()->create(['company_id' => $otherCompany->id]);
        $otherContract = Contract::factory()->create([
            'company_id' => $otherCompany->id,
            'project_id' => $otherProject->id,
        ]);
        Proposal::factory()->create(['project_id' => $otherProject->id]);
        Invoice::factory()->create(['contract_id' => $otherContract->id]);
        Payment::factory()->create(['contract_id' => $otherContract->id]);

        $this->get('/exports?status='.CompanyStatus::FollowUp->value.'&source_id='.$source->id)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('summary.companies', 1)
                ->where('summary.projects', 1)
                ->where('summary.proposals', 1)
                ->where('summary.contracts', 1)
                ->where('summary.invoices', 1)
                ->where('summary.payments', 1)
                ->where('summary.total', 6)
                ->where('filters.status', CompanyStatus::FollowUp->value));

        $response = $this->get('/exports/clients?status='.CompanyStatus::FollowUp->value.'&source_id='.$source->id);
        $response->assertOk();

        $path = $response->baseResponse->getFile()->getPathname();
        $spreadsheet = IOFactory::load($path);

        foreach ([
            'companies' => 2,
            'projects' => 2,
            'proposals' => 2,
            'contracts' => 2,
            'invoices' => 2,
            'payments' => 2,
        ] as $sheetKey => $expectedHighestRow) {
            $sheet = $spreadsheet->getSheetByName(__('exports.sheets.'.$sheetKey));
            $this->assertSame($expectedHighestRow, $sheet->getHighestRow(), $sheetKey);
        }
    }

    public function test_export_validates_period_range(): void
    {
        $this->from('/exports')
            ->get('/exports?period_from='.now()->toDateString().'&period_to='.now()->subDay()->toDateString())
            ->assertSessionHasErrors('period_to');
    }

    public function test_guest_cannot_access_export(): void
    {
        auth()->logout();

        $this->get('/exports')->assertRedirect(route('login'));
        $this->get('/exports/clients')->assertRedirect(route('login'));
    }

    /**
     * @return array{0: Company, 1: Project, 2: Contract, 3: Milestone}
     */
    private function makeExportDataset(): array
    {
        $source = Source::factory()->create(['name' => 'Referral']);
        $company = Company::factory()->create([
            'name' => 'PT Export Test',
            'sector' => 'Teknologi',
            'source_id' => $source->id,
            'status' => CompanyStatus::Baru->value,
        ]);
        CompanyPic::factory()->primary()->create([
            'company_id' => $company->id,
            'name' => 'Rina',
        ]);
        $project = Project::factory()->create([
            'company_id' => $company->id,
            'name' => 'Proyek Export',
        ]);
        $contract = Contract::factory()->create([
            'company_id' => $company->id,
            'project_id' => $project->id,
            'base_contract_value' => 25000000,
        ]);
        $milestone = Milestone::factory()->forContract($contract)->create([
            'title' => 'DP 50%',
            'termin_amount' => 12500000,
        ]);

        return [$company, $project, $contract, $milestone];
    }
}
