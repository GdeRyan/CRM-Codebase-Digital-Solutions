<?php

namespace App\Services;

use App\Enums\ContractStatus;
use App\Enums\PaymentVerificationStatus;
use App\Enums\ProposalStatus;
use App\Models\Contract;
use App\Models\FollowUp;
use App\Models\Payment;
use App\Models\Project;
use App\Models\Proposal;
use App\Models\RetentionActivity;
use Illuminate\Support\Collection;

/**
 * Service ini menyusun daftar pengingat aktif dari data CRM.
 */
class ReminderService
{
    /**
     * @return array<int, array<string, mixed>>
     */
    public function all(): array
    {
        return $this->build()->values()->all();
    }

    public function count(): int
    {
        return $this->build()->count();
    }

    /**
     * Ringkasan jumlah pengingat per tingkat.
     *
     * @param  array<int, array<string, mixed>>  $items
     * @return array<string, int>
     */
    public function summary(array $items): array
    {
        return [
            'total' => count($items),
            'danger' => collect($items)->where('severity', 'danger')->count(),
            'warning' => collect($items)->where('severity', 'warning')->count(),
            'info' => collect($items)->where('severity', 'info')->count(),
        ];
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function build(): Collection
    {
        $items = collect();

        FollowUp::query()
            ->where('status', 'pending')
            ->whereDate('scheduled_at', '<=', today())
            ->with(['company:id,name', 'project:id,name'])
            ->orderBy('scheduled_at')
            ->get()
            ->each(function (FollowUp $followUp) use ($items): void {
                $isOverdue = $followUp->scheduled_at->lt(today());

                $items->push([
                    'key' => 'follow-up-'.$followUp->id,
                    'type' => 'follow_up',
                    'severity' => $isOverdue ? 'danger' : 'warning',
                    'title' => __($isOverdue ? 'notifications.items.follow_up_overdue' : 'notifications.items.follow_up_today', [
                        'company' => $followUp->company?->name ?? '-',
                    ]),
                    'description' => $followUp->project?->name ?? __('followUps.card.noProject'),
                    'due_at' => $followUp->scheduled_at->toIso8601String(),
                    'url' => route('follow-ups.index', ['tab' => $isOverdue ? 'overdue' : 'today']),
                ]);
            });

        Proposal::query()
            ->whereIn('status', [ProposalStatus::Sent->value, ProposalStatus::Revision->value])
            ->with(['project.company:id,name'])
            ->orderByDesc('created_at')
            ->get()
            ->each(function (Proposal $proposal) use ($items): void {
                $isRevision = $proposal->status === ProposalStatus::Revision;

                $items->push([
                    'key' => 'proposal-'.$proposal->id,
                    'type' => 'proposal',
                    'severity' => $isRevision ? 'warning' : 'info',
                    'title' => __(
                        $isRevision
                            ? 'notifications.items.proposal_revision'
                            : 'notifications.items.proposal_sent',
                        [
                            'version' => $proposal->version_label,
                            'company' => $proposal->project?->company?->name ?? '-',
                        ],
                    ),
                    'description' => $proposal->project?->name ?? '-',
                    'due_at' => $proposal->created_at?->toIso8601String(),
                    'url' => route('proposals.index', [
                        'status' => $isRevision ? ProposalStatus::Revision->value : ProposalStatus::Sent->value,
                    ]),
                ]);
            });

        Contract::query()
            ->whereIn('status', [ContractStatus::Draft->value, ContractStatus::Pending->value])
            ->with(['company:id,name', 'project:id,name'])
            ->orderByDesc('created_at')
            ->get()
            ->each(function (Contract $contract) use ($items): void {
                $items->push([
                    'key' => 'contract-'.$contract->id,
                    'type' => 'contract',
                    'severity' => 'warning',
                    'title' => __('notifications.items.contract_pending', [
                        'number' => $contract->contract_number,
                    ]),
                    'description' => __('notifications.items.contract_pending_desc', [
                        'company' => $contract->company?->name ?? '-',
                        'project' => $contract->project?->name ?? '-',
                    ]),
                    'due_at' => $contract->created_at?->toIso8601String(),
                    'url' => route('contracts.show', $contract),
                ]);
            });

        Payment::query()
            ->where('verification_status', PaymentVerificationStatus::Pending->value)
            ->with(['contract.company:id,name', 'contract.project:id,name'])
            ->orderByDesc('created_at')
            ->get()
            ->each(function (Payment $payment) use ($items): void {
                $items->push([
                    'key' => 'payment-'.$payment->id,
                    'type' => 'payment',
                    'severity' => 'warning',
                    'title' => __('notifications.items.payment_pending', [
                        'type' => $payment->payment_type->label(),
                        'company' => $payment->contract?->company?->name ?? '-',
                    ]),
                    'description' => 'Rp '.number_format((float) $payment->amount, 0, ',', '.')
                        .' · '.($payment->contract?->project?->name ?? '-'),
                    'due_at' => $payment->created_at?->toIso8601String(),
                    'url' => route('payments.index', ['status' => PaymentVerificationStatus::Pending->value]),
                ]);
            });

        RetentionActivity::query()
            ->needsFollowUp()
            ->whereNotNull('next_follow_up_at')
            ->whereDate('next_follow_up_at', '<=', today())
            ->with(['company:id,name', 'project:id,name'])
            ->orderBy('next_follow_up_at')
            ->get()
            ->each(function (RetentionActivity $activity) use ($items): void {
                $isOverdue = $activity->next_follow_up_at->lt(today());

                $items->push([
                    'key' => 'retention-'.$activity->id,
                    'type' => 'retention',
                    'severity' => $isOverdue ? 'danger' : 'warning',
                    'title' => __(
                        $isOverdue
                            ? 'notifications.items.retention_follow_up_overdue'
                            : 'notifications.items.retention_follow_up_due',
                        ['company' => $activity->company?->name ?? '-'],
                    ),
                    'description' => __('notifications.items.retention_follow_up_desc', [
                        'title' => $activity->title,
                        'project' => $activity->project?->name ?? __('followUps.card.noProject'),
                    ]),
                    'due_at' => $activity->next_follow_up_at->toIso8601String(),
                    'url' => route('retentions.index', [
                        'tab' => 'follow_up',
                        'company_id' => $activity->company_id,
                    ]),
                ]);
            });

        Project::query()
            ->whereNull('final_outcome')
            ->whereNotNull('deadline')
            ->whereDate('deadline', '<=', today()->addDays(7))
            ->with('company:id,name')
            ->orderBy('deadline')
            ->get()
            ->each(function (Project $project) use ($items): void {
                $isOverdue = $project->deadline->lt(today());

                $items->push([
                    'key' => 'project-'.$project->id,
                    'type' => 'deadline',
                    'severity' => $isOverdue ? 'danger' : 'warning',
                    'title' => __(
                        $isOverdue
                            ? 'notifications.items.project_overdue'
                            : 'notifications.items.project_deadline',
                        ['project' => $project->name],
                    ),
                    'description' => __('notifications.items.project_deadline_desc', [
                        'company' => $project->company?->name ?? '-',
                        'date' => $project->deadline->format('d-m-Y'),
                    ]),
                    'due_at' => $project->deadline->toIso8601String(),
                    'url' => route('projects.show', $project),
                ]);
            });

        $rank = ['danger' => 0, 'warning' => 1, 'info' => 2];

        return $items
            ->sortBy(fn (array $item) => sprintf(
                '%d|%s',
                $rank[$item['severity']] ?? 3,
                $item['due_at'] ?? '',
            ))
            ->values();
    }
}
