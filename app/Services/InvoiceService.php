<?php

namespace App\Services;

use App\Enums\InvoiceStatus;
use App\Models\Contract;
use App\Models\Invoice;
use App\Models\Milestone;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Service dokumen invoice.
 */
class InvoiceService
{
    public function __construct(
        private readonly DocumentSequenceService $sequences,
    ) {}

    /**
     * @throws ValidationException
     */
    public function create(array $data, User $user): Invoice
    {
        return DB::transaction(function () use ($data): Invoice {
            $contract = Contract::query()->findOrFail($data['contract_id']);
            $milestone = $this->resolveMilestone($contract, $data['milestone_id'] ?? null);
            $amount = filled($data['amount'] ?? null)
                ? $data['amount']
                : ($milestone?->termin_amount ?? $contract->base_contract_value);

            $invoice = Invoice::create([
                'contract_id' => $contract->id,
                'milestone_id' => $milestone?->id,
                'payment_id' => null,
                'invoice_number' => $this->sequences->next('invoice', 'INV'),
                'issue_date' => $data['issue_date'] ?? today()->toDateString(),
                'due_date' => $data['due_date'] ?? null,
                'amount' => $amount,
                'status' => InvoiceStatus::Draft->value,
                'notes' => $this->nullable($data['notes'] ?? null),
                'paid_at' => null,
            ]);

            return $invoice->load($this->relations());
        });
    }

    /**
     * @throws ValidationException
     */
    public function update(Invoice $invoice, array $data): Invoice
    {
        return DB::transaction(function () use ($invoice, $data): Invoice {
            $contract = $invoice->contract()->firstOrFail();
            $milestone = $this->resolveMilestone($contract, $data['milestone_id'] ?? null);

            $invoice->update([
                'milestone_id' => $milestone?->id,
                'issue_date' => $data['issue_date'] ?? $invoice->issue_date,
                'due_date' => $data['due_date'] ?? null,
                'amount' => $data['amount'] ?? 0,
                'notes' => $this->nullable($data['notes'] ?? null),
            ]);

            return $invoice->refresh()->load($this->relations());
        });
    }

    /**
     * @throws ValidationException
     */
    public function updateStatus(Invoice $invoice, InvoiceStatus $status): Invoice
    {
        return DB::transaction(function () use ($invoice, $status): Invoice {
            $locked = Invoice::query()->lockForUpdate()->findOrFail($invoice->getKey());

            if ($locked->status === $status) {
                throw ValidationException::withMessages([
                    'status' => __('messages.invoice_status_same'),
                ]);
            }

            $locked->update([
                'status' => $status->value,
                'paid_at' => $status === InvoiceStatus::Lunas ? ($locked->paid_at ?? now()) : null,
            ]);

            return $locked->refresh()->load($this->relations());
        });
    }

    public function delete(Invoice $invoice): void
    {
        $invoice->delete();
    }

    /**
     * @return array<string, mixed>
     */
    public function payload(Invoice $invoice): array
    {
        $contract = $invoice->contract;
        $project = $contract?->project;
        $company = $contract?->company;
        $effective = $invoice->effectiveStatus();

        return [
            'id' => $invoice->id,
            'invoice_number' => $invoice->invoice_number,
            'contract_id' => $invoice->contract_id,
            'contract' => $contract ? [
                'id' => $contract->id,
                'contract_number' => $contract->contract_number,
                'show_url' => route('contracts.show', $contract),
                'project_name' => $project?->name,
                'company_name' => $company?->name,
            ] : null,
            'milestone_id' => $invoice->milestone_id,
            'milestone' => $invoice->milestone ? [
                'id' => $invoice->milestone->id,
                'sequence_no' => $invoice->milestone->sequence_no,
                'title' => $invoice->milestone->title,
            ] : null,
            'payment_id' => $invoice->payment_id,
            'issue_date' => $invoice->issue_date?->toDateString(),
            'due_date' => $invoice->due_date?->toDateString(),
            'amount' => (float) $invoice->amount,
            'status' => $effective->value,
            'status_label' => $effective->label(),
            'stored_status' => $invoice->status->value,
            'notes' => $invoice->notes,
            'paid_at' => $invoice->paid_at?->toIso8601String(),
            'created_at' => $invoice->created_at?->toIso8601String(),
            'pdf_url' => route('invoices.pdf', $invoice),
            'update_url' => route('invoices.update', $invoice),
            'status_url' => route('invoices.status.update', $invoice),
            'delete_url' => route('invoices.destroy', $invoice),
            'contract_url' => $contract ? route('contracts.show', $contract) : null,
        ];
    }

    /**
     * @throws ValidationException
     */
    private function resolveMilestone(Contract $contract, mixed $milestoneId): ?Milestone
    {
        if (blank($milestoneId)) {
            return null;
        }

        $milestone = Milestone::query()->find((int) $milestoneId);

        if ($milestone === null || $milestone->contract_id !== $contract->id) {
            throw ValidationException::withMessages([
                'milestone_id' => __('messages.invoice_milestone_mismatch'),
            ]);
        }

        return $milestone;
    }

    private function relations(): array
    {
        return ['contract.project.company', 'contract.company', 'milestone', 'payment'];
    }

    private function nullable(?string $value): ?string
    {
        return filled($value) ? trim($value) : null;
    }
}
