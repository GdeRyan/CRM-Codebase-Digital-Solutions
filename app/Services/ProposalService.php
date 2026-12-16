<?php

namespace App\Services;

use App\Enums\CompanyStatus;
use App\Enums\CompanyStatusTrigger;
use App\Enums\ProposalStatus;
use App\Models\Project;
use App\Models\Proposal;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * Service ini mengatur versi proposal dan keputusannya.
 */
class ProposalService
{
    public function __construct(
        private readonly CompanyService $companies,
    ) {}

    public function create(array $data, User $user): Proposal
    {
        return DB::transaction(function () use ($data, $user): Proposal {
            $project = Project::query()->lockForUpdate()->findOrFail($data['project_id']);

            $existingCount = Proposal::withTrashed()
                ->where('project_id', $project->id)
                ->count();

            $proposal = Proposal::create([
                'project_id' => $project->id,
                'follow_up_id' => filled($data['follow_up_id'] ?? null) ? (int) $data['follow_up_id'] : null,
                'version_label' => 'v1.'.$existingCount,
                'file_url' => $this->storeFile($data['file'] ?? null),
                'revision_notes' => $this->nullable($data['revision_notes'] ?? null),
                'snapshot_total_cost' => $data['snapshot_total_cost'] ?? 0,
                'status' => ProposalStatus::Draft->value,
                'is_approved' => false,
                'uploaded_by' => $user->id,
            ]);

            return $proposal->load(['project.company', 'uploadedBy']);
        });
    }

    public function update(Proposal $proposal, array $data): Proposal
    {
        return DB::transaction(function () use ($proposal, $data): Proposal {
            $attributes = [
                'snapshot_total_cost' => $data['snapshot_total_cost'] ?? 0,
                'revision_notes' => $this->nullable($data['revision_notes'] ?? null),
            ];

            if (($data['file'] ?? null) instanceof UploadedFile) {
                $oldFile = $proposal->file_url;
                $attributes['file_url'] = $this->storeFile($data['file']);

                if ($oldFile && Storage::disk('local')->exists($oldFile)) {
                    Storage::disk('local')->delete($oldFile);
                }
            }

            $proposal->update($attributes);

            return $proposal->refresh()->load(['project.company', 'uploadedBy']);
        });
    }

    /**
     * @throws ValidationException
     */
    public function updateStatus(
        Proposal $proposal,
        ProposalStatus $status,
        ?string $notes,
        User $user,
    ): Proposal {
        return DB::transaction(function () use ($proposal, $status, $notes, $user): Proposal {
            $locked = Proposal::query()->lockForUpdate()->findOrFail($proposal->getKey());
            $notes = trim((string) $notes);

            if ($locked->status === $status) {
                throw ValidationException::withMessages([
                    'status' => __('messages.proposal_status_same'),
                ]);
            }

            if ($status->requiresNotes() && $notes === '') {
                throw ValidationException::withMessages([
                    'revision_notes' => __('messages.proposal_notes_required'),
                ]);
            }

            $locked->update([
                'status' => $status->value,
                'is_approved' => $status === ProposalStatus::Approved,
                'revision_notes' => $notes !== ''
                    ? $notes
                    : $locked->revision_notes,
            ]);

            $project = Project::query()->lockForUpdate()->findOrFail($locked->project_id);

            if ($status === ProposalStatus::Approved) {
                $project->update([
                    'final_outcome' => 'deal',
                    'outcome_reason' => null,
                    'decided_at' => now(),
                    'updated_by' => $user->id,
                ]);
            } elseif ($status === ProposalStatus::Rejected) {
                $project->update([
                    'final_outcome' => 'batal',
                    'outcome_reason' => $notes,
                    'decided_at' => now(),
                    'updated_by' => $user->id,
                ]);
            } elseif ($project->final_outcome !== null) {
                $project->update([
                    'final_outcome' => null,
                    'outcome_reason' => null,
                    'decided_at' => null,
                    'updated_by' => $user->id,
                ]);
            }

            $company = $project->company()->withTrashed()->first();

            if ($company !== null) {
                if (
                    in_array($status, [ProposalStatus::Sent, ProposalStatus::Approved], true)
                    && $company->status->isBeforeProposal()
                ) {
                    $this->companies->transitionStatus(
                        $company,
                        CompanyStatus::Proposal,
                        CompanyStatusTrigger::ProposalSent,
                        $user,
                        $status === ProposalStatus::Approved
                            ? 'Proposal disetujui klien.'
                            : 'Proposal dikirim ke klien.',
                    );
                } elseif (
                    $status === ProposalStatus::Revision
                    && $company->status === CompanyStatus::Proposal
                ) {
                    $this->companies->transitionStatus(
                        $company,
                        CompanyStatus::FollowUp,
                        CompanyStatusTrigger::Manual,
                        $user,
                        'Klien meminta revisi proposal.',
                    );
                }
            }

            return $locked->refresh()->load(['project.company', 'uploadedBy']);
        });
    }

    public function delete(Proposal $proposal): void
    {
        $proposal->delete();
    }

    /**
     * @return array<string, mixed>
     */
    public function payload(Proposal $proposal): array
    {
        $project = $proposal->project;

        return [
            'id' => $proposal->id,
            'project_id' => $proposal->project_id,
            'project' => $project ? [
                'id' => $project->id,
                'name' => $project->name,
                'show_url' => route('projects.show', $project),
                'company' => $project->company ? [
                    'id' => $project->company->id,
                    'name' => $project->company->name,
                    'status' => $project->company->status?->value,
                    'status_label' => $project->company->status?->label(),
                    'show_url' => route('clients.show', $project->company),
                    'primary_pic' => $project->company->primaryPic ? [
                        'name' => $project->company->primaryPic->name,
                        'phone' => $project->company->primaryPic->phone,
                    ] : null,
                ] : null,
            ] : null,
            'follow_up_id' => $proposal->follow_up_id,
            'version_label' => $proposal->version_label,
            'file_url' => $proposal->file_url ? route('proposals.file', $proposal) : null,
            'pdf_url' => route('proposals.pdf', $proposal),
            'revision_notes' => $proposal->revision_notes,
            'snapshot_total_cost' => (float) $proposal->snapshot_total_cost,
            'status' => $proposal->status->value,
            'status_label' => $proposal->status->label(),
            'is_approved' => $proposal->is_approved,
            'uploaded_by' => $proposal->uploadedBy?->name,
            'created_at' => $proposal->created_at?->toIso8601String(),
            'update_url' => route('proposals.update', $proposal),
            'status_url' => route('proposals.status.update', $proposal),
            'delete_url' => route('proposals.destroy', $proposal),
        ];
    }

    private function storeFile(?UploadedFile $file): ?string
    {
        if (! $file instanceof UploadedFile) {
            return null;
        }

        return $file->store('proposals', 'local');
    }

    private function nullable(?string $value): ?string
    {
        return filled($value) ? trim($value) : null;
    }
}
