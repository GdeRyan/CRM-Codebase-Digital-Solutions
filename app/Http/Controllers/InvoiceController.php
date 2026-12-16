<?php

namespace App\Http\Controllers;

use App\Enums\InvoiceStatus;
use App\Http\Requests\Invoice\StoreInvoiceRequest;
use App\Http\Requests\Invoice\UpdateInvoiceRequest;
use App\Http\Requests\Invoice\UpdateInvoiceStatusRequest;
use App\Models\Contract;
use App\Models\Invoice;
use App\Services\InvoicePdfService;
use App\Services\InvoiceService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Controller dokumen invoice.
 */
class InvoiceController extends Controller
{
    public function __construct(
        private readonly InvoiceService $invoices,
        private readonly InvoicePdfService $pdf,
    ) {}

    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Invoice::class);

        $filters = [
            'q' => $request->string('q')->toString(),
            'status' => $request->string('status')->toString(),
            'contract_id' => $request->string('contract_id')->toString(),
        ];

        $invoices = Invoice::query()
            ->with(['contract.project.company', 'contract.company', 'milestone', 'payment'])
            ->when($filters['q'] !== '', function (Builder $query) use ($filters): void {
                $term = '%'.$filters['q'].'%';

                $query->where(function (Builder $query) use ($term): void {
                    $query->where('invoice_number', 'like', $term)
                        ->orWhere('notes', 'like', $term)
                        ->orWhereHas('contract', function (Builder $query) use ($term): void {
                            $query->where('contract_number', 'like', $term)
                                ->orWhereHas('project', fn (Builder $query) => $query->where('name', 'like', $term))
                                ->orWhereHas('company', fn (Builder $query) => $query->where('name', 'like', $term));
                        });
                });
            })
            ->when($filters['status'] !== '', function (Builder $query) use ($filters): void {
                if ($filters['status'] === InvoiceStatus::JatuhTempo->value) {
                    $query->where('status', InvoiceStatus::Terkirim->value)
                        ->whereDate('due_date', '<', today());
                } elseif ($filters['status'] === InvoiceStatus::Terkirim->value) {
                    $query->where('status', InvoiceStatus::Terkirim->value)
                        ->where(function (Builder $query): void {
                            $query->whereNull('due_date')->orWhereDate('due_date', '>=', today());
                        });
                } elseif (InvoiceStatus::tryFrom($filters['status']) !== null) {
                    $query->where('status', $filters['status']);
                }
            })
            ->when(
                $filters['contract_id'] !== '' && ctype_digit($filters['contract_id']),
                fn (Builder $query) => $query->where('contract_id', $filters['contract_id']),
            )
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(12)
            ->withQueryString()
            ->through(fn (Invoice $invoice) => $this->invoices->payload($invoice));

        return Inertia::render('Invoices/Index', [
            'invoices' => $invoices,
            'filters' => $filters,
            'statuses' => InvoiceStatus::options(),
            'contracts' => $this->contractOptions(),
            'storeUrl' => route('invoices.store'),
            'openCreate' => $request->boolean('create'),
            'preselectedContractId' => $request->integer('contract_id') ?: null,
        ]);
    }

    public function create(): RedirectResponse
    {
        $this->authorize('create', Invoice::class);

        return redirect()->route('invoices.index', ['create' => 1]);
    }

    public function store(StoreInvoiceRequest $request): RedirectResponse
    {
        $this->authorize('create', Invoice::class);

        $this->invoices->create($request->validated(), $request->user());

        return redirect()
            ->route('invoices.index')
            ->with('success', __('messages.invoice_created'));
    }

    public function update(UpdateInvoiceRequest $request, Invoice $invoice): RedirectResponse
    {
        $this->authorize('update', $invoice);

        $this->invoices->update($invoice, $request->validated());

        return back()->with('success', __('messages.invoice_updated'));
    }

    public function updateStatus(UpdateInvoiceStatusRequest $request, Invoice $invoice): RedirectResponse
    {
        $this->authorize('update', $invoice);

        $this->invoices->updateStatus($invoice, InvoiceStatus::from($request->validated('status')));

        return back()->with('success', __('messages.invoice_status_updated'));
    }

    public function destroy(Invoice $invoice): RedirectResponse
    {
        $this->authorize('delete', $invoice);

        $this->invoices->delete($invoice);

        return back()->with('success', __('messages.invoice_deleted'));
    }

    public function pdf(Invoice $invoice): HttpResponse
    {
        $this->authorize('view', $invoice);

        $content = $this->pdf->generate($invoice);
        $filename = str_replace('/', '-', $invoice->invoice_number).'.pdf';

        return response($content, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$filename.'"',
        ]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function contractOptions(): array
    {
        return Contract::query()
            ->with(['project:id,name', 'company:id,name', 'milestones:id,contract_id,sequence_no,title,termin_amount'])
            ->orderByDesc('created_at')
            ->get(['id', 'company_id', 'project_id', 'contract_number', 'base_contract_value', 'status'])
            ->map(fn (Contract $contract) => [
                'id' => $contract->id,
                'contract_number' => $contract->contract_number,
                'project_name' => $contract->project?->name,
                'company_name' => $contract->company?->name,
                'base_contract_value' => (float) $contract->base_contract_value,
                'milestones' => $contract->milestones->map(fn ($milestone) => [
                    'id' => $milestone->id,
                    'sequence_no' => $milestone->sequence_no,
                    'title' => $milestone->title,
                    'termin_amount' => (float) $milestone->termin_amount,
                ])->values()->all(),
            ])
            ->values()
            ->all();
    }
}
