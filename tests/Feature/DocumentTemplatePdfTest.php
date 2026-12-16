<?php

namespace Tests\Feature;

use App\Enums\CompanyStatus;
use App\Enums\FeaturePriority;
use App\Enums\FeatureStatus;
use App\Enums\ProposalStatus;
use App\Models\Company;
use App\Models\ComplexityRate;
use App\Models\Contract;
use App\Models\Milestone;
use App\Models\Project;
use App\Models\ProjectFeature;
use App\Models\Proposal;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DocumentTemplatePdfTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->actingAs(User::factory()->create());
    }

    public function test_proposal_template_pdf_can_be_generated_with_project_features(): void
    {
        $rate = ComplexityRate::factory()->create([
            'level_name' => 'sedang',
            'default_cost' => 3000000,
        ]);
        [$company, $project] = $this->makeProject('PT Contoh Proposal', 'Website Profil Perusahaan');
        ProjectFeature::factory()->create([
            'project_id' => $project->id,
            'complexity_rate_id' => $rate->id,
            'name' => 'Halaman Profil',
            'feature_cost' => 3000000,
            'priority' => FeaturePriority::Mvp->value,
            'status' => FeatureStatus::Pending->value,
        ]);
        ProjectFeature::factory()->create([
            'project_id' => $project->id,
            'complexity_rate_id' => $rate->id,
            'name' => 'Formulir Kontak',
            'feature_cost' => 4500000,
            'priority' => FeaturePriority::Tinggi->value,
            'status' => FeatureStatus::Pending->value,
        ]);

        $proposal = Proposal::factory()->create([
            'project_id' => $project->id,
            'version_label' => 'v1.0',
            'snapshot_total_cost' => 7500000,
            'status' => ProposalStatus::Sent->value,
            'revision_notes' => 'Penawaran awal untuk kebutuhan company profile.',
        ]);

        $response = $this->get("/proposals/{$proposal->id}/pdf");

        $response->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $response->headers->get('content-type'));
        $this->assertStringContainsString('proposal-v1.0.pdf', (string) $response->headers->get('content-disposition'));

        $content = $response->getContent();
        $this->assertStringStartsWith('%PDF-1.4', $content);
        $this->assertStringContainsString('PROPOSAL PENAWARAN', $content);
        $this->assertStringContainsString('PT Contoh Proposal', $content);
        $this->assertStringContainsString('Website Profil Perusahaan', $content);
        $this->assertStringContainsString('Halaman Profil', $content);
        $this->assertStringContainsString('Formulir Kontak', $content);
        $this->assertStringContainsString('Total Penawaran', $content);
        $this->assertStringContainsString('Rp 7.500.000', $content);
    }

    public function test_proposal_template_pdf_supports_multiple_pages(): void
    {
        $rate = ComplexityRate::factory()->create([
            'level_name' => 'ringan',
            'default_cost' => 1500000,
        ]);
        [, $project] = $this->makeProject('PT Multi Halaman', 'Aplikasi Internal');

        for ($index = 1; $index <= 32; $index++) {
            ProjectFeature::factory()->create([
                'project_id' => $project->id,
                'complexity_rate_id' => $rate->id,
                'name' => 'Fitur '.$index,
                'feature_cost' => 1500000,
                'priority' => FeaturePriority::Sedang->value,
                'status' => FeatureStatus::Pending->value,
            ]);
        }

        $proposal = Proposal::factory()->create([
            'project_id' => $project->id,
            'version_label' => 'v1.2',
            'snapshot_total_cost' => 48000000,
        ]);

        $content = $this->get("/proposals/{$proposal->id}/pdf")->assertOk()->getContent();

        $this->assertGreaterThan(1, preg_match_all('/\/Type \/Page\b/', $content));
        $this->assertStringContainsString('Halaman 1 dari', $content);
    }

    public function test_contract_spk_and_nda_template_pdfs_can_be_generated(): void
    {
        [$company, $project] = $this->makeProject('PT Contoh Kontrak', 'Sistem Kasir');
        $contract = Contract::factory()->create([
            'company_id' => $company->id,
            'project_id' => $project->id,
            'contract_number' => 'SPK/2026/0101',
            'base_contract_value' => 25000000,
            'approved_by_name' => 'Budi Santoso',
        ]);
        Milestone::factory()->forContract($contract)->create([
            'title' => 'DP 50%',
            'termin_amount' => 12500000,
        ]);
        Milestone::factory()->forContract($contract)->create([
            'sequence_no' => 2,
            'title' => 'Pelunasan',
            'termin_amount' => 12500000,
        ]);

        $spk = $this->get("/contracts/{$contract->id}/pdf/spk");
        $spk->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $spk->headers->get('content-type'));
        $this->assertStringContainsString('SPK-2026-0101-spk.pdf', (string) $spk->headers->get('content-disposition'));
        $spkContent = $spk->getContent();
        $this->assertStringStartsWith('%PDF-1.4', $spkContent);
        $this->assertStringContainsString('SURAT PERJANJIAN KERJA', $spkContent);
        $this->assertStringContainsString('SPK/2026/0101', $spkContent);
        $this->assertStringContainsString('PT Contoh Kontrak', $spkContent);
        $this->assertStringContainsString('Sistem Kasir', $spkContent);
        $this->assertStringContainsString('DP 50%', $spkContent);
        $this->assertStringContainsString('Budi Santoso', $spkContent);

        $nda = $this->get("/contracts/{$contract->id}/pdf/nda");
        $nda->assertOk();
        $ndaContent = $nda->getContent();
        $this->assertStringStartsWith('%PDF-1.4', $ndaContent);
        $this->assertStringContainsString('PERJANJIAN KERAHASIAAN', $ndaContent);
        $this->assertStringContainsString('SPK/2026/0101', $ndaContent);
        $this->assertStringContainsString('PT Contoh Kontrak', $ndaContent);
        $this->assertStringContainsString('PASAL 4 - JANGKA WAKTU', $ndaContent);
    }

    public function test_invalid_contract_template_returns_not_found(): void
    {
        $contract = Contract::factory()->create();

        $this->get("/contracts/{$contract->id}/pdf/unknown")->assertNotFound();
    }

    public function test_contract_and_proposal_payloads_expose_template_urls_and_contact(): void
    {
        [$company, $project] = $this->makeProject('PT Payload', 'Proyek Payload');
        $contract = Contract::factory()->create([
            'company_id' => $company->id,
            'project_id' => $project->id,
        ]);
        $proposal = Proposal::factory()->create(['project_id' => $project->id]);

        $this->get('/contracts')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('contracts.data.0.template_pdf_urls.spk', route('contracts.pdf', [$contract, 'spk']))
                ->where('contracts.data.0.template_pdf_urls.nda', route('contracts.pdf', [$contract, 'nda'])));

        $this->get('/proposals')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('proposals.data.0.pdf_url', route('proposals.pdf', $proposal))
                ->has('proposals.data.0.project.company.primary_pic'));
    }

    public function test_guest_cannot_download_template_pdfs(): void
    {
        $proposal = Proposal::factory()->create();
        $contract = Contract::factory()->create();
        auth()->logout();

        $this->get("/proposals/{$proposal->id}/pdf")->assertRedirect(route('login'));
        $this->get("/contracts/{$contract->id}/pdf/spk")->assertRedirect(route('login'));
        $this->get("/contracts/{$contract->id}/pdf/nda")->assertRedirect(route('login'));
    }

    /**
     * @return array{0: Company, 1: Project}
     */
    private function makeProject(string $companyName, string $projectName): array
    {
        $company = Company::factory()->create([
            'name' => $companyName,
            'status' => CompanyStatus::Aktif->value,
        ]);
        $project = Project::factory()->create([
            'company_id' => $company->id,
            'name' => $projectName,
            'description' => 'Deskripsi proyek untuk pengujian template PDF.',
            'problem_solved' => 'Proses manual membutuhkan waktu lama.',
            'required_features' => 'Manajemen data dan laporan.',
            'business_rules' => 'Data harus valid dan tercatat.',
        ]);

        return [$company, $project];
    }
}
