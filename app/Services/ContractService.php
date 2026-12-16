<?php

namespace App\Services;

use App\Enums\CompanyStatus;
use App\Enums\CompanyStatusTrigger;
use App\Enums\ContractStatus;
use App\Enums\PaymentVerificationStatus;
use App\Models\Contract;
use App\Models\Project;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * Service ini mengatur kontrak/SPK proyek.
 */
class ContractService
{
    public function __construct(
        private readonly DocumentSequenceService $sequences,
        private readonly CompanyService $companies,
    ) {}

    public function create(array $data): Contract
    {
        return DB::transaction(function () use ($data): Contract {
            $project = Project::query()->findOrFail($data['project_id']);

            $contract = Contract::create([
                'company_id' => $project->company_id,
                'project_id' => $project->id,
                'contract_number' => $this->sequences->next('contract', 'SPK'),
                'base_contract_value' => $data['base_contract_value'] ?? 0,
                'contract_file_url' => $this->storeFile($data['contract_file'] ?? null, 'contract-file'),
                'signed_file_url' => $this->storeFile($data['signed_file'] ?? null, 'signed-file'),
                'status' => ContractStatus::Draft->value,
                'is_approved_signed' => false,
                'approved_by_name' => $this->nullable($data['approved_by_name'] ?? null),
                'signed_at' => $data['signed_at'] ?? null,
            ]);

            return $contract->load(['company', 'project']);
        });
    }

    public function update(Contract $contract, array $data): Contract
    {
        return DB::transaction(function () use ($contract, $data): Contract {
            $attributes = [
                'base_contract_value' => $data['base_contract_value'] ?? 0,
                'approved_by_name' => $this->nullable($data['approved_by_name'] ?? null),
                'signed_at' => $data['signed_at'] ?? null,
            ];

            foreach (['contract_file' => 'contract_file_url', 'signed_file' => 'signed_file_url'] as $input => $column) {
                if (($data[$input] ?? null) instanceof UploadedFile) {
                    $old = $contract->{$column};
                    $attributes[$column] = $this->storeFile($data[$input], $column === 'contract_file_url' ? 'contract-file' : 'signed-file');

                    if ($old && Storage::disk('local')->exists($old)) {
                        Storage::disk('local')->delete($old);
                    }
                }
            }

            $contract->update($attributes);

            return $contract->refresh()->load(['company', 'project']);
        });
    }

    /**
     * @throws ValidationException
     */
    public function updateStatus(Contract $contract, ContractStatus $status, User $user): Contract
    {
        return DB::transaction(function () use ($contract, $status, $user): Contract {
            $locked = Contract::query()->lockForUpdate()->findOrFail($contract->getKey());

            if ($locked->status === $status) {
                throw ValidationException::withMessages([
                    'status' => __('messages.contract_status_same'),
                ]);
            }

            if ($status->requiresSignedDocument()) {
                $errors = [];

                if (blank($locked->signed_file_url)) {
                    $errors['signed_file'] = __('messages.contract_signed_required');
                }

                if (blank($locked->approved_by_name)) {
                    $errors['approved_by_name'] = __('messages.contract_approver_required');
                }

                if ($errors !== []) {
                    throw ValidationException::withMessages($errors);
                }
            }

            $attributes = [
                'status' => $status->value,
                'is_approved_signed' => $status->requiresSignedDocument(),
            ];

            if ($status->requiresSignedDocument() && $locked->signed_at === null) {
                $attributes['signed_at'] = now();
            }

            $locked->update($attributes);
            $locked->refresh();

            $company = $locked->company()->first();

            if ($company !== null && $status->requiresSignedDocument()) {
                $hasVerifiedPayment = $locked->payments()
                    ->where('verification_status', PaymentVerificationStatus::Terverifikasi->value)
                    ->exists();

                if ($hasVerifiedPayment && $company->status->isBeforeProposal()) {
                    $this->companies->transitionStatus(
                        $company,
                        CompanyStatus::Aktif,
                        CompanyStatusTrigger::PaymentVerified,
                        $user,
                        'Kontrak aktif dan pembayaran terverifikasi.',
                    );
                } elseif (
                    $hasVerifiedPayment
                    && $company->status === CompanyStatus::Proposal
                ) {
                    $this->companies->transitionStatus(
                        $company,
                        CompanyStatus::Aktif,
                        CompanyStatusTrigger::PaymentVerified,
                        $user,
                        'Kontrak aktif dan pembayaran terverifikasi.',
                    );
                }

                if ($status === ContractStatus::Selesai && $company->status === CompanyStatus::Aktif) {
                    $this->companies->transitionStatus(
                        $company,
                        CompanyStatus::Retensi,
                        CompanyStatusTrigger::ContractCompleted,
                        $user,
                        'Kontrak selesai dan proyek masuk tahap retensi.',
                    );
                }
            }

            return $locked->load(['company', 'project']);
        });
    }

    public function delete(Contract $contract): void
    {
        DB::transaction(function () use ($contract): void {
            $contract->milestones()->delete();
            $contract->payments()->delete();
            $contract->delete();
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function payload(Contract $contract): array
    {
        $project = $contract->project;
        $company = $contract->company;

        return [
            'id' => $contract->id,
            'contract_number' => $contract->contract_number,
            'base_contract_value' => (float) $contract->base_contract_value,
            'status' => $contract->status->value,
            'status_label' => $contract->status->label(),
            'is_approved_signed' => $contract->is_approved_signed,
            'approved_by_name' => $contract->approved_by_name,
            'signed_at' => $contract->signed_at?->toIso8601String(),
            'project_id' => $contract->project_id,
            'project' => $project ? [
                'id' => $project->id,
                'name' => $project->name,
                'show_url' => route('projects.show', $project),
            ] : null,
            'company_id' => $contract->company_id,
            'company' => $company ? [
                'id' => $company->id,
                'name' => $company->name,
                'status' => $company->status?->value,
                'status_label' => $company->status?->label(),
                'show_url' => route('clients.show', $company),
            ] : null,
            'contract_file_url' => $contract->contract_file_url
                ? route('contracts.file', [$contract, 'contract'])
                : null,
            'signed_file_url' => $contract->signed_file_url
                ? route('contracts.file', [$contract, 'signed'])
                : null,
            'template_pdf_urls' => [
                'spk' => route('contracts.pdf', [$contract, 'spk']),
                'nda' => route('contracts.pdf', [$contract, 'nda']),
            ],
            'created_at' => $contract->created_at?->toIso8601String(),
            'show_url' => route('contracts.show', $contract),
            'update_url' => route('contracts.update', $contract),
            'status_url' => route('contracts.status.update', $contract),
            'delete_url' => route('contracts.destroy', $contract),
        ];
    }

    private function storeFile(?UploadedFile $file, string $prefix): ?string
    {
        if (! $file instanceof UploadedFile) {
            return null;
        }

        return $file->storeAs(
            'contracts',
            $prefix.'-'.uniqid().'.'.$file->getClientOriginalExtension(),
            'local',
        );
    }

    private function nullable(?string $value): ?string
    {
        return filled($value) ? trim($value) : null;
    }
}
