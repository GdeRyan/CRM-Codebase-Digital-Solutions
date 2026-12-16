<?php

namespace App\Services;

use App\Enums\CompanyStatus;
use App\Enums\CompanyStatusTrigger;
use App\Enums\ContractStatus;
use App\Enums\MilestonePaymentStatus;
use App\Enums\PaymentVerificationStatus;
use App\Models\Contract;
use App\Models\Invoice;
use App\Models\Milestone;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * Service ini mengatur pembayaran termin dan verifikasinya.
 */
class PaymentService
{
    public function __construct(
        private readonly CompanyService $companies,
    ) {}

    /**
     * @throws ValidationException
     */
    public function create(array $data, User $user): Payment
    {
        return DB::transaction(function () use ($data): Payment {
            $contract = Contract::query()->findOrFail($data['contract_id']);
            $milestoneId = $this->validateMilestone($contract, $data['milestone_id'] ?? null);

            $payment = Payment::create([
                'contract_id' => $contract->id,
                'milestone_id' => $milestoneId,
                'payment_type' => $data['payment_type'],
                'amount' => $data['amount'],
                'proof_file_url' => $this->storeFile($data['proof_file'] ?? null),
                'verification_status' => PaymentVerificationStatus::Pending->value,
                'paid_at' => null,
            ]);

            return $payment->load(['contract.project.company', 'milestone']);
        });
    }

    /**
     * @throws ValidationException
     */
    public function update(Payment $payment, array $data): Payment
    {
        return DB::transaction(function () use ($payment, $data): Payment {
            $contract = $payment->contract()->firstOrFail();
            $milestoneId = $this->validateMilestone($contract, $data['milestone_id'] ?? null);

            $attributes = [
                'milestone_id' => $milestoneId,
                'payment_type' => $data['payment_type'],
                'amount' => $data['amount'],
            ];

            if (($data['proof_file'] ?? null) instanceof UploadedFile) {
                $old = $payment->proof_file_url;
                $attributes['proof_file_url'] = $this->storeFile($data['proof_file']);

                if ($old && Storage::disk('local')->exists($old)) {
                    Storage::disk('local')->delete($old);
                }
            }

            $payment->update($attributes);

            return $payment->refresh()->load(['contract.project.company', 'milestone']);
        });
    }

    /**
     * @throws ValidationException
     */
    public function verify(
        Payment $payment,
        PaymentVerificationStatus $status,
        User $user,
    ): Payment {
        return DB::transaction(function () use ($payment, $status, $user): Payment {
            $locked = Payment::query()->lockForUpdate()->findOrFail($payment->getKey());

            if ($locked->verification_status === $status) {
                throw ValidationException::withMessages([
                    'verification_status' => __('messages.payment_status_same'),
                ]);
            }

            if ($status === PaymentVerificationStatus::Terverifikasi && blank($locked->proof_file_url)) {
                throw ValidationException::withMessages([
                    'verification_status' => __('messages.payment_proof_required'),
                ]);
            }

            $attributes = [
                'verification_status' => $status->value,
                'paid_at' => $status === PaymentVerificationStatus::Terverifikasi ? now() : null,
            ];

            $locked->update($attributes);
            $locked->refresh();

            if ($locked->milestone_id !== null) {
                $milestone = Milestone::query()->find($locked->milestone_id);

                if ($milestone !== null) {
                    $milestone->update([
                        'payment_status' => $status === PaymentVerificationStatus::Terverifikasi
                            ? MilestonePaymentStatus::Lunas->value
                            : MilestonePaymentStatus::Pending->value,
                    ]);
                }
            }

            if ($status === PaymentVerificationStatus::Terverifikasi) {
                $invoice = Invoice::query()
                    ->where('contract_id', $locked->contract_id)
                    ->when(
                        $locked->milestone_id !== null,
                        fn ($query) => $query->where('milestone_id', $locked->milestone_id),
                        fn ($query) => $query->whereNull('milestone_id'),
                    )
                    ->where('status', '!=', 'lunas')
                    ->orderBy('id')
                    ->first();

                if ($invoice !== null) {
                    $invoice->update([
                        'status' => 'lunas',
                        'paid_at' => now(),
                        'payment_id' => $locked->id,
                    ]);
                }

                $contract = $locked->contract()->with('company')->first();

                if (
                    $contract !== null
                    && in_array($contract->status, [ContractStatus::Aktif, ContractStatus::Selesai], true)
                ) {
                    $company = $contract->company;

                    if (
                        $company !== null
                        && in_array(
                            $company->status,
                            [CompanyStatus::Baru, CompanyStatus::FollowUp, CompanyStatus::Proposal],
                            true,
                        )
                    ) {
                        $this->companies->transitionStatus(
                            $company,
                            CompanyStatus::Aktif,
                            CompanyStatusTrigger::PaymentVerified,
                            $user,
                            'Pembayaran terverifikasi dan kontrak aktif.',
                        );
                    }
                }
            } else {
                Invoice::query()
                    ->where('payment_id', $locked->id)
                    ->get()
                    ->each(fn (Invoice $invoice) => $invoice->update([
                        'status' => 'terkirim',
                        'paid_at' => null,
                        'payment_id' => null,
                    ]));
            }

            return $locked->load(['contract.project.company', 'milestone']);
        });
    }

    public function delete(Payment $payment): void
    {
        $payment->delete();
    }

    /**
     * @return array<string, mixed>
     */
    public function payload(Payment $payment): array
    {
        $contract = $payment->contract;
        $project = $contract?->project;
        $company = $contract?->company;

        return [
            'id' => $payment->id,
            'contract_id' => $payment->contract_id,
            'contract' => $contract ? [
                'id' => $contract->id,
                'contract_number' => $contract->contract_number,
                'status' => $contract->status?->value,
                'status_label' => $contract->status?->label(),
                'show_url' => route('contracts.show', $contract),
                'project_name' => $project?->name,
                'company_name' => $company?->name,
            ] : null,
            'milestone_id' => $payment->milestone_id,
            'milestone' => $payment->milestone ? [
                'id' => $payment->milestone->id,
                'title' => $payment->milestone->title,
                'sequence_no' => $payment->milestone->sequence_no,
            ] : null,
            'payment_type' => $payment->payment_type->value,
            'payment_type_label' => $payment->payment_type->label(),
            'amount' => (float) $payment->amount,
            'proof_file_url' => $payment->proof_file_url
                ? route('payments.proof', $payment)
                : null,
            'verification_status' => $payment->verification_status->value,
            'verification_status_label' => $payment->verification_status->label(),
            'paid_at' => $payment->paid_at?->toIso8601String(),
            'created_at' => $payment->created_at?->toIso8601String(),
            'update_url' => route('payments.update', $payment),
            'verify_url' => route('payments.verify', $payment),
            'delete_url' => route('payments.destroy', $payment),
        ];
    }

    /**
     * @throws ValidationException
     */
    private function validateMilestone(Contract $contract, mixed $milestoneId): ?int
    {
        if (blank($milestoneId)) {
            return null;
        }

        $milestone = Milestone::query()->find((int) $milestoneId);

        if ($milestone === null || $milestone->contract_id !== $contract->id) {
            throw ValidationException::withMessages([
                'milestone_id' => __('messages.milestone_contract_mismatch'),
            ]);
        }

        return $milestone->id;
    }

    private function storeFile(?UploadedFile $file): ?string
    {
        if (! $file instanceof UploadedFile) {
            return null;
        }

        return $file->storeAs(
            'payments',
            'proof-'.uniqid().'.'.$file->getClientOriginalExtension(),
            'local',
        );
    }
}
