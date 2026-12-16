<?php

namespace Tests\Feature;

use App\Enums\CompanyStatus;
use App\Enums\CompanyStatusTrigger;
use App\Enums\ContractStatus;
use App\Enums\MilestonePaymentStatus;
use App\Enums\MilestoneWorkStatus;
use App\Enums\PaymentType;
use App\Enums\PaymentVerificationStatus;
use App\Models\Company;
use App\Models\Contract;
use App\Models\Milestone;
use App\Models\Payment;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ContractPaymentTest extends TestCase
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

    public function test_contract_index_can_be_rendered(): void
    {
        $this->makeContract();

        $this->get('/contracts')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Contracts/Index')
                ->has('contracts.data', 1)
                ->has('statuses', 4)
                ->has('projects'));
    }

    public function test_contract_is_created_with_auto_number_and_uploaded_files(): void
    {
        Storage::fake('local');

        $project = $this->makeProject();

        $this->post('/contracts', [
            'project_id' => $project->id,
            'base_contract_value' => 50000000,
            'approved_by_name' => 'Budi Santoso',
            'contract_file' => UploadedFile::fake()->create('draft.pdf', 100, 'application/pdf'),
            'signed_file' => UploadedFile::fake()->create('spk.pdf', 100, 'application/pdf'),
        ])->assertRedirect();

        $contract = Contract::firstOrFail();

        $this->assertSame($project->company_id, $contract->company_id);
        $this->assertMatchesRegularExpression('/^SPK\/\d{4}\/0001$/', $contract->contract_number);
        $this->assertSame(ContractStatus::Draft, $contract->status);
        $this->assertSame('50000000.00', $contract->base_contract_value);
        $this->assertNotNull($contract->contract_file_url);
        $this->assertNotNull($contract->signed_file_url);
        Storage::disk('local')->assertExists($contract->contract_file_url);
        Storage::disk('local')->assertExists($contract->signed_file_url);

        $this->get(route('contracts.file', [$contract, 'signed']))->assertOk();

        $secondProject = $this->makeProject();

        $this->post('/contracts', [
            'project_id' => $secondProject->id,
            'base_contract_value' => 10000000,
        ])->assertRedirect();

        $second = Contract::latest('id')->firstOrFail();
        $this->assertMatchesRegularExpression('/\/0002$/', $second->contract_number);
    }

    public function test_contract_status_requires_signed_file_and_signer(): void
    {
        $contract = $this->makeContract(['base_contract_value' => 20000000]);

        $this->from('/contracts')
            ->patch("/contracts/{$contract->id}/status", [
                'status' => ContractStatus::Aktif->value,
            ])
            ->assertSessionHasErrors(['signed_file', 'approved_by_name']);

        $this->assertSame(ContractStatus::Draft, $contract->fresh()->status);

        Storage::fake('local');

        $this->put("/contracts/{$contract->id}", [
            'base_contract_value' => 20000000,
            'approved_by_name' => 'Budi Santoso',
            'signed_file' => UploadedFile::fake()->create('spk.pdf', 100, 'application/pdf'),
        ])->assertRedirect();

        $this->patch("/contracts/{$contract->id}/status", [
            'status' => ContractStatus::Aktif->value,
        ])->assertRedirect();

        $contract->refresh();

        $this->assertSame(ContractStatus::Aktif, $contract->status);
        $this->assertTrue($contract->is_approved_signed);
        $this->assertNotNull($contract->signed_at);
    }

    public function test_active_contract_with_verified_payment_moves_company_to_active_and_completed_moves_to_retention(): void
    {
        Storage::fake('local');

        $company = Company::factory()->create(['status' => CompanyStatus::Proposal->value]);
        $project = Project::factory()->create(['company_id' => $company->id]);
        $contract = Contract::factory()->create([
            'company_id' => $company->id,
            'project_id' => $project->id,
            'approved_by_name' => 'Budi Santoso',
            'signed_file_url' => 'contracts/spk.pdf',
            'status' => ContractStatus::Draft->value,
        ]);

        $this->patch("/contracts/{$contract->id}/status", [
            'status' => ContractStatus::Aktif->value,
        ])->assertRedirect();

        $this->assertSame(CompanyStatus::Proposal, $company->fresh()->status);

        $this->post('/payments', [
            'contract_id' => $contract->id,
            'payment_type' => PaymentType::Dp->value,
            'amount' => 10000000,
            'proof_file' => UploadedFile::fake()->create('proof.pdf', 50, 'application/pdf'),
        ])->assertRedirect();

        $payment = Payment::firstOrFail();

        $this->patch("/payments/{$payment->id}/verify", [
            'verification_status' => PaymentVerificationStatus::Terverifikasi->value,
        ])->assertRedirect();

        $this->assertSame(PaymentVerificationStatus::Terverifikasi, $payment->fresh()->verification_status);
        $this->assertNotNull($payment->fresh()->paid_at);
        $this->assertSame(CompanyStatus::Aktif, $company->fresh()->status);

        $this->assertDatabaseHas('company_status_logs', [
            'company_id' => $company->id,
            'from_status' => CompanyStatus::Proposal->value,
            'to_status' => CompanyStatus::Aktif->value,
            'trigger_source' => CompanyStatusTrigger::PaymentVerified->value,
        ]);

        $this->patch("/contracts/{$contract->id}/status", [
            'status' => ContractStatus::Selesai->value,
        ])->assertRedirect();

        $this->assertSame(CompanyStatus::Retensi, $company->fresh()->status);
        $this->assertDatabaseHas('company_status_logs', [
            'company_id' => $company->id,
            'to_status' => CompanyStatus::Retensi->value,
            'trigger_source' => CompanyStatusTrigger::ContractCompleted->value,
        ]);
    }

    public function test_milestones_can_be_created_updated_and_deleted(): void
    {
        $contract = $this->makeContract();

        $this->post("/contracts/{$contract->id}/milestones", [
            'title' => 'DP 50%',
            'due_date' => now()->addWeek()->toDateString(),
            'work_status' => MilestoneWorkStatus::BelumMulai->value,
            'termin_amount' => 12500000,
            'payment_status' => MilestonePaymentStatus::Pending->value,
        ])->assertRedirect();

        $milestone = Milestone::firstOrFail();
        $this->assertSame($contract->project_id, $milestone->project_id);
        $this->assertSame($contract->id, $milestone->contract_id);
        $this->assertSame(1, $milestone->sequence_no);

        $this->post("/contracts/{$contract->id}/milestones", [
            'title' => 'Pelunasan',
            'work_status' => MilestoneWorkStatus::BelumMulai->value,
            'termin_amount' => 12500000,
            'payment_status' => MilestonePaymentStatus::Pending->value,
        ])->assertRedirect();

        $second = Milestone::latest('id')->firstOrFail();
        $this->assertSame(2, $second->sequence_no);

        $this->put("/milestones/{$milestone->id}", [
            'title' => 'DP 50% Revisi',
            'work_status' => MilestoneWorkStatus::Selesai->value,
            'termin_amount' => 12000000,
            'payment_status' => MilestonePaymentStatus::Ditagih->value,
        ])->assertRedirect();

        $milestone->refresh();
        $this->assertSame('DP 50% Revisi', $milestone->title);
        $this->assertSame(MilestoneWorkStatus::Selesai, $milestone->work_status);
        $this->assertSame(MilestonePaymentStatus::Ditagih, $milestone->payment_status);

        $this->delete("/milestones/{$milestone->id}")->assertRedirect();
        $this->assertSoftDeleted($milestone);
    }

    public function test_payment_requires_proof_for_verification_and_updates_milestone(): void
    {
        Storage::fake('local');

        $contract = $this->makeContract(['status' => ContractStatus::Aktif->value]);
        $milestone = Milestone::factory()->forContract($contract)->create([
            'payment_status' => MilestonePaymentStatus::Pending->value,
        ]);

        $this->post('/payments', [
            'contract_id' => $contract->id,
            'milestone_id' => $milestone->id,
            'payment_type' => PaymentType::Dp->value,
            'amount' => 15000000,
        ])->assertRedirect();

        $payment = Payment::firstOrFail();

        $this->from('/payments')
            ->patch("/payments/{$payment->id}/verify", [
                'verification_status' => PaymentVerificationStatus::Terverifikasi->value,
            ])
            ->assertSessionHasErrors('verification_status');

        $this->put("/payments/{$payment->id}", [
            'milestone_id' => $milestone->id,
            'payment_type' => PaymentType::Dp->value,
            'amount' => 15000000,
            'proof_file' => UploadedFile::fake()->create('proof.png', 50, 'image/png'),
        ])->assertRedirect();

        $payment->refresh();
        $this->assertNotNull($payment->proof_file_url);
        $this->get(route('payments.proof', $payment))->assertOk();

        $this->patch("/payments/{$payment->id}/verify", [
            'verification_status' => PaymentVerificationStatus::Terverifikasi->value,
        ])->assertRedirect();

        $this->assertSame(PaymentVerificationStatus::Terverifikasi, $payment->fresh()->verification_status);
        $this->assertNotNull($payment->fresh()->paid_at);
        $this->assertSame(MilestonePaymentStatus::Lunas, $milestone->fresh()->payment_status);

        $this->patch("/payments/{$payment->id}/verify", [
            'verification_status' => PaymentVerificationStatus::Ditolak->value,
        ])->assertRedirect();

        $this->assertSame(PaymentVerificationStatus::Ditolak, $payment->fresh()->verification_status);
        $this->assertNull($payment->fresh()->paid_at);
    }

    public function test_payment_rejects_milestone_from_another_contract(): void
    {
        $contractA = $this->makeContract();
        $contractB = $this->makeContract();
        $milestoneB = Milestone::factory()->forContract($contractB)->create();

        $this->from('/payments')->post('/payments', [
            'contract_id' => $contractA->id,
            'milestone_id' => $milestoneB->id,
            'payment_type' => PaymentType::Termin->value,
            'amount' => 5000000,
        ])->assertSessionHasErrors('milestone_id');
    }

    public function test_payment_index_and_contract_detail_can_be_rendered(): void
    {
        Storage::fake('local');

        $contract = $this->makeContract(['status' => ContractStatus::Aktif->value]);
        $milestone = Milestone::factory()->forContract($contract)->create();
        $payment = Payment::factory()->create([
            'contract_id' => $contract->id,
            'milestone_id' => $milestone->id,
            'payment_type' => PaymentType::Dp->value,
            'verification_status' => PaymentVerificationStatus::Pending->value,
        ]);

        $this->get('/payments')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Payments/Index')
                ->has('payments.data', 1)
                ->has('statuses', 3)
                ->has('contracts'));

        $this->get("/payments?status=pending&contract_id={$contract->id}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('payments.data', 1)
                ->where('payments.data.0.id', $payment->id));

        $this->get("/contracts/{$contract->id}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Contracts/Show')
                ->has('contract')
                ->has('milestones', 1)
                ->has('payments', 1)
                ->has('contractStatuses', 4));
    }

    public function test_guest_cannot_access_contracts_and_payments(): void
    {
        auth()->logout();
        $contract = $this->makeContract();

        $this->get('/contracts')->assertRedirect(route('login'));
        $this->get('/payments')->assertRedirect(route('login'));
        $this->post('/contracts', [])->assertRedirect(route('login'));
        $this->post('/payments', [])->assertRedirect(route('login'));
        $this->get("/contracts/{$contract->id}")->assertRedirect(route('login'));
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function makeProject(array $companyOverrides = []): Project
    {
        $company = Company::factory()->create($companyOverrides);

        return Project::factory()->create(['company_id' => $company->id]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function makeContract(array $overrides = []): Contract
    {
        $project = $this->makeProject();
        $companyId = $overrides['company_id'] ?? $project->company_id;

        return Contract::factory()->create(array_merge([
            'company_id' => $companyId,
            'project_id' => $project->id,
        ], $overrides));
    }
}
