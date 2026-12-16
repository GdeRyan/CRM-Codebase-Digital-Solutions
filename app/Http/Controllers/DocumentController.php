<?php

namespace App\Http\Controllers;

use App\Enums\ContractStatus;
use App\Enums\InvoiceStatus;
use App\Enums\ProposalStatus;
use App\Models\Contract;
use App\Models\Invoice;
use App\Models\Proposal;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Pusat dokumen terpadu: proposal, kontrak, dan invoice.
 */
class DocumentController extends Controller
{
    private const TYPES = ['proposal', 'contract', 'invoice'];

    public function index(Request $request): Response
    {
        $type = $request->string('type')->toString();
        $type = in_array($type, self::TYPES, true) ? $type : '';

        [$statusType, $statusValue] = $this->parseStatusFilter(
            $request->string('status')->toString(),
        );

        $filters = [
            'q' => $request->string('q')->toString(),
            'type' => $type,
            'status' => $statusType !== null ? $statusType.':'.$statusValue : '',
        ];

        $documents = collect();

        if ($filters['type'] === '' || $filters['type'] === 'proposal') {
            if ($statusType === null || $statusType === 'proposal') {
                $documents = $documents->concat(
                    Proposal::query()
                        ->with(['project.company', 'project'])
                        ->when($statusType === 'proposal', fn ($query) => $query->where('status', $statusValue))
                        ->when($filters['q'] !== '', function ($query) use ($filters): void {
                            $term = '%'.$filters['q'].'%';
                            $query->where(function ($query) use ($term): void {
                                $query->where('version_label', 'like', $term)
                                    ->orWhereHas('project', fn ($query) => $query->where('name', 'like', $term))
                                    ->orWhereHas('project.company', fn ($query) => $query->where('name', 'like', $term));
                            });
                        })
                        ->latest()
                        ->limit(100)
                        ->get()
                        ->map(fn (Proposal $proposal) => $this->proposalRow($proposal)),
                );
            }
        }

        if ($filters['type'] === '' || $filters['type'] === 'contract') {
            if ($statusType === null || $statusType === 'contract') {
                $documents = $documents->concat(
                    Contract::query()
                        ->with(['company', 'project'])
                        ->when($statusType === 'contract', fn ($query) => $query->where('status', $statusValue))
                        ->when($filters['q'] !== '', function ($query) use ($filters): void {
                            $term = '%'.$filters['q'].'%';
                            $query->where(function ($query) use ($term): void {
                                $query->where('contract_number', 'like', $term)
                                    ->orWhere('approved_by_name', 'like', $term)
                                    ->orWhereHas('project', fn ($query) => $query->where('name', 'like', $term))
                                    ->orWhereHas('company', fn ($query) => $query->where('name', 'like', $term));
                            });
                        })
                        ->latest()
                        ->limit(100)
                        ->get()
                        ->map(fn (Contract $contract) => $this->contractRow($contract)),
                );
            }
        }

        if ($filters['type'] === '' || $filters['type'] === 'invoice') {
            if ($statusType === null || $statusType === 'invoice') {
                $documents = $documents->concat(
                    Invoice::query()
                        ->with(['contract.company', 'contract.project', 'milestone'])
                        ->when($statusType === 'invoice', function ($query) use ($statusValue): void {
                            if ($statusValue === InvoiceStatus::JatuhTempo->value) {
                                $query->where('status', InvoiceStatus::Terkirim->value)
                                    ->whereDate('due_date', '<', today());
                            } elseif ($statusValue === InvoiceStatus::Terkirim->value) {
                                $query->where('status', InvoiceStatus::Terkirim->value)
                                    ->where(function ($query): void {
                                        $query->whereNull('due_date')->orWhereDate('due_date', '>=', today());
                                    });
                            } else {
                                $query->where('status', $statusValue);
                            }
                        })
                        ->when($filters['q'] !== '', function ($query) use ($filters): void {
                            $term = '%'.$filters['q'].'%';
                            $query->where(function ($query) use ($term): void {
                                $query->where('invoice_number', 'like', $term)
                                    ->orWhereHas('contract', function ($query) use ($term): void {
                                        $query->where('contract_number', 'like', $term)
                                            ->orWhereHas('project', fn ($query) => $query->where('name', 'like', $term))
                                            ->orWhereHas('company', fn ($query) => $query->where('name', 'like', $term));
                                    });
                            });
                        })
                        ->latest()
                        ->limit(100)
                        ->get()
                        ->map(fn (Invoice $invoice) => $this->invoiceRow($invoice)),
                );
            }
        }

        $sorted = $documents->sortByDesc(fn (array $doc) => $doc['sort_date'])->values();

        $page = max(1, $request->integer('page', 1));
        $perPage = 12;
        $paginator = new LengthAwarePaginator(
            $sorted->forPage($page, $perPage)->values(),
            $sorted->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()],
        );

        $statuses = collect([
            ...$this->statusOptions('proposal', ProposalStatus::options()),
            ...$this->statusOptions('contract', ContractStatus::options()),
            ...$this->statusOptions('invoice', InvoiceStatus::options()),
        ])->values()->all();

        return Inertia::render('Documents/Index', [
            'documents' => $paginator->withQueryString(),
            'filters' => $filters,
            'types' => [
                ['value' => 'proposal', 'label' => __('documents.types.proposal')],
                ['value' => 'contract', 'label' => __('documents.types.contract')],
                ['value' => 'invoice', 'label' => __('documents.types.invoice')],
            ],
            'statuses' => $statuses,
        ]);
    }

    /**
     * @return array{0: ?string, 1: ?string}
     */
    private function parseStatusFilter(string $raw): array
    {
        [$type, $value] = array_pad(explode(':', $raw, 2), 2, null);

        if (! in_array($type, self::TYPES, true) || $value === null || $value === '') {
            return [null, null];
        }

        $valid = match ($type) {
            'proposal' => ProposalStatus::tryFrom($value) !== null,
            'contract' => ContractStatus::tryFrom($value) !== null,
            'invoice' => InvoiceStatus::tryFrom($value) !== null,
            default => false,
        };

        return $valid ? [$type, $value] : [null, null];
    }

    /**
     * @param  array<int, array{value: string, label: string}>  $options
     * @return array<int, array{type: string, value: string, label: string}>
     */
    private function statusOptions(string $type, array $options): array
    {
        return array_map(
            fn (array $status) => [
                'type' => $type,
                'value' => $type.':'.$status['value'],
                'label' => __('documents.types.'.$type).' · '.$status['label'],
            ],
            $options,
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function proposalRow(Proposal $proposal): array
    {
        $project = $proposal->project;
        $company = $project?->company;

        return [
            'id' => 'proposal-'.$proposal->id,
            'type' => 'proposal',
            'type_label' => __('documents.types.proposal'),
            'title' => 'Proposal '.$proposal->version_label,
            'company' => $company?->name,
            'company_url' => $company ? route('clients.show', $company) : null,
            'project' => $project?->name,
            'project_url' => $project ? route('projects.show', $project) : null,
            'status' => $proposal->status->value,
            'status_label' => $proposal->status->label(),
            'amount' => (float) $proposal->snapshot_total_cost,
            'date' => $proposal->created_at?->toDateString(),
            'file_url' => $proposal->file_url
                ? route('proposals.file', $proposal)
                : route('proposals.pdf', $proposal),
            'action_url' => route('proposals.index', ['project_id' => $proposal->project_id]),
            'sort_date' => $proposal->created_at?->toIso8601String(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function contractRow(Contract $contract): array
    {
        return [
            'id' => 'contract-'.$contract->id,
            'type' => 'contract',
            'type_label' => __('documents.types.contract'),
            'title' => $contract->contract_number,
            'company' => $contract->company?->name,
            'company_url' => $contract->company ? route('clients.show', $contract->company) : null,
            'project' => $contract->project?->name,
            'project_url' => $contract->project ? route('projects.show', $contract->project) : null,
            'status' => $contract->status->value,
            'status_label' => $contract->status->label(),
            'amount' => (float) $contract->base_contract_value,
            'date' => $contract->created_at?->toDateString(),
            'file_url' => $contract->signed_file_url
                ? route('contracts.file', [$contract, 'signed'])
                : ($contract->contract_file_url
                    ? route('contracts.file', [$contract, 'contract'])
                    : route('contracts.pdf', [$contract, 'spk'])),
            'action_url' => route('contracts.show', $contract),
            'sort_date' => $contract->created_at?->toIso8601String(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function invoiceRow(Invoice $invoice): array
    {
        $contract = $invoice->contract;
        $effective = $invoice->effectiveStatus();

        return [
            'id' => 'invoice-'.$invoice->id,
            'type' => 'invoice',
            'type_label' => __('documents.types.invoice'),
            'title' => $invoice->invoice_number,
            'company' => $contract?->company?->name,
            'company_url' => $contract?->company ? route('clients.show', $contract->company) : null,
            'project' => $contract?->project?->name,
            'project_url' => $contract?->project ? route('projects.show', $contract->project) : null,
            'status' => $effective->value,
            'status_label' => $effective->label(),
            'amount' => (float) $invoice->amount,
            'date' => $invoice->issue_date?->toDateString(),
            'file_url' => route('invoices.pdf', $invoice),
            'action_url' => route('invoices.index', ['contract_id' => $invoice->contract_id]),
            'sort_date' => $invoice->created_at?->toIso8601String(),
        ];
    }
}
