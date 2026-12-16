<?php

namespace App\Http\Controllers;

use App\Enums\ContractStatus;
use App\Enums\MilestonePaymentStatus;
use App\Enums\MilestoneWorkStatus;
use App\Enums\PaymentType;
use App\Enums\PaymentVerificationStatus;
use App\Http\Requests\Contract\StoreContractRequest;
use App\Http\Requests\Contract\UpdateContractRequest;
use App\Http\Requests\Contract\UpdateContractStatusRequest;
use App\Models\Contract;
use App\Models\Project;
use App\Services\ContractPdfService;
use App\Services\ContractService;
use App\Services\MilestoneService;
use App\Services\PaymentService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Controller ini menangani kontrak/SPK proyek.
 */
class ContractController extends Controller
{
    public function __construct(
        private readonly ContractService $contracts,
        private readonly MilestoneService $milestones,
        private readonly PaymentService $payments,
        private readonly ContractPdfService $pdf,
    ) {}

    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Contract::class);

        $filters = [
            'q' => $request->string('q')->toString(),
            'status' => $request->string('status')->toString(),
            'project_id' => $request->string('project_id')->toString(),
        ];

        $contracts = Contract::query()
            ->with(['company:id,name,status', 'project:id,company_id,name'])
            ->withCount(['milestones', 'payments'])
            ->when($filters['q'] !== '', function (Builder $query) use ($filters): void {
                $term = '%'.$filters['q'].'%';

                $query->where(function (Builder $query) use ($term): void {
                    $query->where('contract_number', 'like', $term)
                        ->orWhere('approved_by_name', 'like', $term)
                        ->orWhereHas('project', fn (Builder $query) => $query->where('name', 'like', $term))
                        ->orWhereHas('company', fn (Builder $query) => $query->where('name', 'like', $term));
                });
            })
            ->when(
                $filters['status'] !== '' && ContractStatus::tryFrom($filters['status']) !== null,
                fn (Builder $query) => $query->where('status', $filters['status']),
            )
            ->when(
                $filters['project_id'] !== '' && ctype_digit($filters['project_id']),
                fn (Builder $query) => $query->where('project_id', $filters['project_id']),
            )
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString()
            ->through(fn (Contract $contract) => array_merge($this->contracts->payload($contract), [
                'milestones_count' => $contract->milestones_count,
                'payments_count' => $contract->payments_count,
            ]));

        return Inertia::render('Contracts/Index', [
            'contracts' => $contracts,
            'filters' => $filters,
            'statuses' => ContractStatus::options(),
            'projects' => $this->projectOptions(),
            'storeUrl' => route('contracts.store'),
            'openCreate' => $request->boolean('create'),
            'preselectedProjectId' => $request->integer('project_id') ?: null,
        ]);
    }

    public function create(): RedirectResponse
    {
        $this->authorize('create', Contract::class);

        return redirect()->route('contracts.index', ['create' => 1]);
    }

    public function store(StoreContractRequest $request): RedirectResponse
    {
        $this->authorize('create', Contract::class);

        $contract = $this->contracts->create($request->validated());

        return redirect()
            ->route('contracts.show', $contract)
            ->with('success', __('messages.contract_created'));
    }

    public function show(Contract $contract): Response
    {
        $this->authorize('view', $contract);

        $contract->load([
            'company',
            'project',
            'milestones',
            'payments.contract.project.company',
            'payments.contract.company',
            'payments.milestone',
        ]);

        return Inertia::render('Contracts/Show', [
            'contract' => $this->contracts->payload($contract),
            'milestones' => $contract->milestones
                ->sortBy('sequence_no')
                ->values()
                ->map(fn ($milestone) => $this->milestones->payload($milestone))
                ->all(),
            'payments' => $contract->payments
                ->sortByDesc('created_at')
                ->values()
                ->map(fn ($payment) => $this->payments->payload($payment))
                ->all(),
            'contractStatuses' => ContractStatus::options(),
            'milestoneWorkStatuses' => MilestoneWorkStatus::options(),
            'milestonePaymentStatuses' => MilestonePaymentStatus::options(),
            'paymentTypes' => PaymentType::options(),
            'paymentVerificationStatuses' => PaymentVerificationStatus::options(),
            'contractIndexUrl' => route('contracts.index'),
            'paymentIndexUrl' => route('payments.index'),
            'invoiceIndexUrl' => route('invoices.index'),
            'updateUrl' => route('contracts.update', $contract),
            'statusUrl' => route('contracts.status.update', $contract),
            'milestoneStoreUrl' => route('milestones.store', $contract),
            'paymentStoreUrl' => route('payments.store'),
        ]);
    }

    public function update(UpdateContractRequest $request, Contract $contract): RedirectResponse
    {
        $this->authorize('update', $contract);

        $this->contracts->update($contract, $request->validated());

        return back()->with('success', __('messages.contract_updated'));
    }

    public function updateStatus(UpdateContractStatusRequest $request, Contract $contract): RedirectResponse
    {
        $this->authorize('update', $contract);

        $this->contracts->updateStatus(
            $contract,
            ContractStatus::from($request->validated('status')),
            $request->user(),
        );

        return back()->with('success', __('messages.contract_status_updated'));
    }

    public function destroy(Contract $contract): RedirectResponse
    {
        $this->authorize('delete', $contract);

        $this->contracts->delete($contract);

        return redirect()
            ->route('contracts.index')
            ->with('success', __('messages.contract_deleted'));
    }

    public function file(Contract $contract, string $type): BinaryFileResponse
    {
        $this->authorize('view', $contract);

        $path = match ($type) {
            'contract' => $contract->contract_file_url,
            'signed' => $contract->signed_file_url,
            default => null,
        };

        abort_unless($path && Storage::disk('local')->exists($path), 404);

        $fileName = str_replace('/', '-', $contract->contract_number).'-'.$type.'.pdf';

        return response()->file(Storage::disk('local')->path($path), [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$fileName.'"',
        ]);
    }

    public function pdf(Contract $contract, string $template): HttpResponse
    {
        $this->authorize('view', $contract);

        abort_unless(in_array($template, ['spk', 'nda'], true), 404);

        $content = $this->pdf->generate($contract, $template);
        $fileName = str_replace('/', '-', $contract->contract_number).'-'.$template.'.pdf';

        return response($content, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$fileName.'"',
        ]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function projectOptions(): array
    {
        return Project::query()
            ->with('company:id,name')
            ->orderByDesc('created_at')
            ->get(['id', 'company_id', 'name'])
            ->map(fn (Project $project) => [
                'id' => $project->id,
                'name' => $project->name,
                'company_id' => $project->company_id,
                'company_name' => $project->company?->name,
            ])
            ->values()
            ->all();
    }
}
