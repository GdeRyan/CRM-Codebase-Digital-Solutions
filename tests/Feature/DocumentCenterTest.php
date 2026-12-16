<?php

namespace Tests\Feature;

use App\Enums\ContractStatus;
use App\Enums\InvoiceStatus;
use App\Enums\ProposalStatus;
use App\Models\Company;
use App\Models\Contract;
use App\Models\Invoice;
use App\Models\Project;
use App\Models\Proposal;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DocumentCenterTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->actingAs(User::factory()->create());
    }

    public function test_document_center_lists_proposals_contracts_and_invoices(): void
    {
        [$project, $contract] = $this->makeProjectWithContract();

        Proposal::factory()->create([
            'project_id' => $project->id,
            'version_label' => 'v1.0',
            'status' => ProposalStatus::Sent->value,
            'created_at' => now()->subDays(2),
        ]);
        Invoice::factory()->create([
            'contract_id' => $contract->id,
            'invoice_number' => 'INV/2026/0001',
            'status' => InvoiceStatus::Draft->value,
            'created_at' => now()->subDay(),
        ]);

        $this->get('/documents')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Documents/Index')
                ->has('documents.data', 3)
                ->has('types', 3)
                ->has('statuses', 13)
                ->where('documents.data.0.type', 'contract')
                ->where('documents.data.0.type_label', __('documents.types.contract'))
                ->where('documents.data.1.type', 'invoice')
                ->where('documents.data.2.type', 'proposal')
                ->where('documents.data.2.type_label', __('documents.types.proposal')));
    }

    public function test_document_center_status_filter_uses_document_type_to_avoid_collisions(): void
    {
        [$companyA, $projectA, $contractA] = $this->makeDocumentSet('PT Alfa');
        [$companyB, $projectB, $contractB] = $this->makeDocumentSet('PT Beta');

        $contractA->update([
            'contract_number' => 'SPK/2026/0101',
            'status' => ContractStatus::Draft->value,
        ]);
        $contractB->update([
            'contract_number' => 'SPK/2026/0102',
            'status' => ContractStatus::Aktif->value,
        ]);

        Proposal::factory()->create([
            'project_id' => $projectA->id,
            'status' => ProposalStatus::Draft->value,
        ]);
        Invoice::factory()->create([
            'contract_id' => $contractA->id,
            'invoice_number' => 'INV/2026/0101',
            'status' => InvoiceStatus::Draft->value,
        ]);
        Invoice::factory()->create([
            'contract_id' => $contractB->id,
            'invoice_number' => 'INV/2026/0102',
            'status' => InvoiceStatus::Lunas->value,
        ]);

        $this->get('/documents?status=contract:aktif')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('documents.data', 1)
                ->where('documents.data.0.type', 'contract')
                ->where('documents.data.0.title', 'SPK/2026/0102'));

        $this->get('/documents?type=contract&status=contract:draft')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('documents.data', 1)
                ->where('documents.data.0.title', 'SPK/2026/0101'));

        $this->get('/documents?type=invoice&status=invoice:lunas')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('documents.data', 1)
                ->where('documents.data.0.title', 'INV/2026/0102'));

        $this->get('/documents?type=proposal&status=contract:draft')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->has('documents.data', 0));
    }

    public function test_document_center_can_filter_by_type_and_search_query(): void
    {
        [$companyA, $projectA, $contractA] = $this->makeDocumentSet('PT Pencarian Satu');
        [$companyB, $projectB, $contractB] = $this->makeDocumentSet('PT Pencarian Dua');

        $contractB->update(['contract_number' => 'SPK/2026/0888']);

        Proposal::factory()->create([
            'project_id' => $projectA->id,
            'version_label' => 'v1.2',
        ]);
        Invoice::factory()->create([
            'contract_id' => $contractA->id,
            'invoice_number' => 'INV/2026/0777',
        ]);

        $this->get('/documents?type=proposal')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('documents.data', 1)
                ->where('documents.data.0.title', 'Proposal v1.2'));

        $this->get('/documents?q=0777')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('documents.data', 1)
                ->where('documents.data.0.title', 'INV/2026/0777'));

        $this->get('/documents?q=Pencarian%20Dua')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('documents.data', 1)
                ->where('documents.data.0.title', 'SPK/2026/0888'));
    }

    public function test_guest_cannot_access_document_center(): void
    {
        auth()->logout();

        $this->get('/documents')->assertRedirect(route('login'));
    }

    /**
     * @return array{0: Company, 1: Project, 2: Contract}
     */
    private function makeDocumentSet(string $companyName): array
    {
        $company = Company::factory()->create(['name' => $companyName]);
        $project = Project::factory()->create([
            'company_id' => $company->id,
            'name' => 'Proyek '.$companyName,
        ]);
        $contract = Contract::factory()->create([
            'company_id' => $company->id,
            'project_id' => $project->id,
        ]);

        return [$company, $project, $contract];
    }

    /**
     * @return array{0: Project, 1: Contract}
     */
    private function makeProjectWithContract(): array
    {
        $company = Company::factory()->create(['name' => 'PT Dokumen']);
        $project = Project::factory()->create([
            'company_id' => $company->id,
            'name' => 'Proyek Dokumen',
        ]);
        $contract = Contract::factory()->create([
            'company_id' => $company->id,
            'project_id' => $project->id,
        ]);

        return [$project, $contract];
    }
}
