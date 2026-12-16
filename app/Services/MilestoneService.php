<?php

namespace App\Services;

use App\Models\Contract;
use App\Models\Milestone;
use Illuminate\Support\Facades\DB;

/**
 * Service ini mengatur milestone proyek.
 */
class MilestoneService
{
    public function create(Contract $contract, array $data): Milestone
    {
        return DB::transaction(function () use ($contract, $data): Milestone {
            Contract::query()->lockForUpdate()->findOrFail($contract->id);

            $sequenceNo = ((int) Milestone::query()
                ->where('contract_id', $contract->id)
                ->max('sequence_no')) + 1;

            return Milestone::create([
                'project_id' => $contract->project_id,
                'contract_id' => $contract->id,
                'sequence_no' => $sequenceNo,
                'title' => trim($data['title']),
                'due_date' => $data['due_date'] ?? null,
                'work_status' => $data['work_status'],
                'termin_amount' => $data['termin_amount'] ?? 0,
                'payment_status' => $data['payment_status'],
            ]);
        });
    }

    public function update(Milestone $milestone, array $data): Milestone
    {
        $milestone->update([
            'title' => trim($data['title']),
            'due_date' => $data['due_date'] ?? null,
            'work_status' => $data['work_status'],
            'termin_amount' => $data['termin_amount'] ?? 0,
            'payment_status' => $data['payment_status'],
        ]);

        return $milestone->refresh();
    }

    public function delete(Milestone $milestone): void
    {
        $milestone->delete();
    }

    /**
     * @return array<string, mixed>
     */
    public function payload(Milestone $milestone): array
    {
        return [
            'id' => $milestone->id,
            'contract_id' => $milestone->contract_id,
            'project_id' => $milestone->project_id,
            'sequence_no' => $milestone->sequence_no,
            'title' => $milestone->title,
            'due_date' => $milestone->due_date?->toDateString(),
            'work_status' => $milestone->work_status->value,
            'work_status_label' => $milestone->work_status->label(),
            'termin_amount' => (float) $milestone->termin_amount,
            'payment_status' => $milestone->payment_status->value,
            'payment_status_label' => $milestone->payment_status->label(),
            'update_url' => route('milestones.update', $milestone),
            'delete_url' => route('milestones.destroy', $milestone),
        ];
    }
}
