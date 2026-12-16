<?php

namespace Tests\Feature;

use App\Enums\ContractStatus;
use App\Enums\InvoiceStatus;
use App\Enums\PaymentType;
use App\Enums\PaymentVerificationStatus;
use App\Models\Company;
use App\Models\Contract;
use App\Models\Invoice;
use App\Models\Milestone;
use App\Models\Payment;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class InvoiceTest extends TestCase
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

    public function test_invoice_index_can_be_rendered_and_filtered(): void
    {
        $contractA = $this->makeContract();
        $contractB = $this->makeContract();
        $milestoneA = Milestone::factory()->forContract($contractA)->create(['title' => 'DP 50%']);

        $overdue = Invoice::factory()->create([
            'contract_id' => $contractA->id,
            'milestone_id' => $milestoneA->id,
            'invoice_number' => 'INV/2026/0090',
            'issue_date' => now()->subDays(10)->toDateString(),
            'due_date' => now()->subDay()->toDateString(),
            'status' => InvoiceStatus::Terkirim->value,
        ]);
        $paid = Invoice::factory()->create([
            'contract_id' => $contractB->id,
            'invoice_number' => 'INV/2026/0091',
            'status' => InvoiceStatus::Lunas->value,
            'paid_at' => now(),
        ]);

        $this->get('/invoices')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Invoices/Index')
                ->has('invoices.data', 2)
                ->has('statuses', 4)
                ->has('contracts', 2)
                ->where('invoices.data.0.status', 'lunas')
                ->where('invoices.data.1.status', 'jatuh_tempo'));

        $this->get('/invoices?status=jatuh_tempo')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('invoices.data', 1)
                ->where('invoices.data.0.id', $overdue->id));

        $this->get('/invoices?q=0091')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('invoices.data', 1)
                ->where('invoices.data.0.id', $paid->id));

        $this->get("/invoices?contract_id={$contractA->id}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('invoices.data', 1)
                ->where('invoices.data.0.id', $overdue->id));
    }

    public function test_invoice_is_created_with_auto_number_and_default_amounts(): void
    {
        $contract = $this->makeContract(['base_contract_value' => 50000000]);
        $milestone = Milestone::factory()->forContract($contract)->create([
            'title' => 'DP 50%',
            'termin_amount' => 25000000,
        ]);

        $this->post('/invoices', [
            'contract_id' => $contract->id,
            'milestone_id' => $milestone->id,
            'issue_date' => now()->toDateString(),
            'due_date' => now()->addDays(14)->toDateString(),
            'amount' => '',
            'notes' => 'Tagihan DP',
        ])->assertRedirect(route('invoices.index'));

        $first = Invoice::query()->firstOrFail();
        $this->assertMatchesRegularExpression('/^INV\/\d{4}\/0001$/', $first->invoice_number);
        $this->assertSame($contract->id, $first->contract_id);
        $this->assertSame($milestone->id, $first->milestone_id);
        $this->assertSame(25000000.0, (float) $first->amount);
        $this->assertSame(InvoiceStatus::Draft, $first->status);
        $this->assertSame('Tagihan DP', $first->notes);

        $this->post('/invoices', [
            'contract_id' => $contract->id,
            'milestone_id' => null,
            'issue_date' => now()->toDateString(),
            'due_date' => null,
            'amount' => '',
        ])->assertRedirect(route('invoices.index'));

        $second = Invoice::query()->latest('id')->firstOrFail();
        $this->assertMatchesRegularExpression('/^INV\/\d{4}\/0002$/', $second->invoice_number);
        $this->assertNull($second->milestone_id);
        $this->assertSame(50000000.0, (float) $second->amount);
    }

    public function test_invoice_validates_milestone_contract_and_dates(): void
    {
        $contractA = $this->makeContract();
        $contractB = $this->makeContract();
        $milestoneB = Milestone::factory()->forContract($contractB)->create();

        $this->post('/invoices', [
            'contract_id' => $contractA->id,
            'milestone_id' => $milestoneB->id,
            'issue_date' => now()->toDateString(),
        ])->assertSessionHasErrors('milestone_id');

        $this->post('/invoices', [
            'contract_id' => $contractA->id,
            'issue_date' => now()->toDateString(),
            'due_date' => now()->subDay()->toDateString(),
        ])->assertSessionHasErrors('due_date');

        $this->post('/invoices', [])->assertSessionHasErrors(['contract_id', 'issue_date']);
        $this->assertDatabaseCount('invoices', 0);
    }

    public function test_invoice_can_be_updated_status_changed_and_deleted(): void
    {
        $contract = $this->makeContract(['base_contract_value' => 30000000]);
        $invoice = Invoice::factory()->create([
            'contract_id' => $contract->id,
            'issue_date' => now()->subDays(10)->toDateString(),
            'due_date' => now()->subDay()->toDateString(),
            'amount' => 30000000,
            'notes' => 'Awal',
        ]);

        $this->put("/invoices/{$invoice->id}", [
            'issue_date' => now()->subDays(10)->toDateString(),
            'due_date' => now()->subDay()->toDateString(),
            'amount' => 27500000,
            'notes' => 'Revisi nominal',
        ])->assertRedirect();

        $invoice->refresh();
        $this->assertSame(27500000.0, (float) $invoice->amount);
        $this->assertSame('Revisi nominal', $invoice->notes);

        $this->patch("/invoices/{$invoice->id}/status", [
            'status' => InvoiceStatus::Terkirim->value,
        ])->assertRedirect();

        $this->assertSame(InvoiceStatus::Terkirim, $invoice->fresh()->status);
        $this->assertSame(InvoiceStatus::JatuhTempo, $invoice->fresh()->effectiveStatus());

        $this->patch("/invoices/{$invoice->id}/status", [
            'status' => InvoiceStatus::Lunas->value,
        ])->assertRedirect();

        $invoice->refresh();
        $this->assertSame(InvoiceStatus::Lunas, $invoice->status);
        $this->assertNotNull($invoice->paid_at);

        $this->from('/invoices')
            ->patch("/invoices/{$invoice->id}/status", [
                'status' => InvoiceStatus::Lunas->value,
            ])
            ->assertSessionHasErrors('status');

        $this->delete("/invoices/{$invoice->id}")->assertRedirect();
        $this->assertSoftDeleted($invoice);
    }

    public function test_payment_verification_syncs_linked_invoice_and_rejection_resets_it(): void
    {
        Storage::fake('local');

        $contract = $this->makeContract(['status' => ContractStatus::Draft->value]);
        $milestone = Milestone::factory()->forContract($contract)->create([
            'termin_amount' => 15000000,
        ]);
        $invoice = Invoice::factory()->create([
            'contract_id' => $contract->id,
            'milestone_id' => $milestone->id,
            'amount' => 15000000,
            'status' => InvoiceStatus::Draft->value,
        ]);

        $this->post('/payments', [
            'contract_id' => $contract->id,
            'milestone_id' => $milestone->id,
            'payment_type' => PaymentType::Dp->value,
            'amount' => 15000000,
            'proof_file' => UploadedFile::fake()->create('proof.pdf', 50, 'application/pdf'),
        ])->assertRedirect();

        $payment = Payment::query()->firstOrFail();

        $this->patch("/payments/{$payment->id}/verify", [
            'verification_status' => PaymentVerificationStatus::Terverifikasi->value,
        ])->assertRedirect();

        $invoice->refresh();
        $this->assertSame(InvoiceStatus::Lunas, $invoice->status);
        $this->assertSame($payment->id, $invoice->payment_id);
        $this->assertNotNull($invoice->paid_at);

        $this->patch("/payments/{$payment->id}/verify", [
            'verification_status' => PaymentVerificationStatus::Ditolak->value,
        ])->assertRedirect();

        $invoice->refresh();
        $this->assertSame(InvoiceStatus::Terkirim, $invoice->status);
        $this->assertNull($invoice->payment_id);
        $this->assertNull($invoice->paid_at);
    }

    public function test_invoice_pdf_can_be_downloaded(): void
    {
        $contract = $this->makeContract();
        $milestone = Milestone::factory()->forContract($contract)->create(['title' => 'Pelunasan']);
        $invoice = Invoice::factory()->create([
            'contract_id' => $contract->id,
            'milestone_id' => $milestone->id,
            'invoice_number' => 'INV/2026/0042',
            'notes' => 'Catatan invoice uji',
        ]);

        $response = $this->get("/invoices/{$invoice->id}/pdf");

        $response->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $response->headers->get('content-type'));
        $this->assertStringContainsString('INV-2026-0042.pdf', (string) $response->headers->get('content-disposition'));

        $content = $response->getContent();
        $this->assertStringStartsWith('%PDF-1.4', $content);
        $this->assertStringContainsString('INV/2026/0042', $content);
        $this->assertStringContainsString('INVOICE', $content);
    }

    public function test_guest_cannot_access_invoices(): void
    {
        $contract = $this->makeContract();
        $invoice = Invoice::factory()->create(['contract_id' => $contract->id]);
        auth()->logout();

        $this->get('/invoices')->assertRedirect(route('login'));
        $this->get("/invoices/{$invoice->id}/pdf")->assertRedirect(route('login'));
        $this->post('/invoices', [])->assertRedirect(route('login'));
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function makeContract(array $overrides = []): Contract
    {
        $company = Company::factory()->create();
        $project = Project::factory()->create(['company_id' => $company->id]);

        return Contract::factory()->create(array_merge([
            'company_id' => $company->id,
            'project_id' => $project->id,
        ], $overrides));
    }
}
