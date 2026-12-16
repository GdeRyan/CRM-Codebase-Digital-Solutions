<?php

namespace App\Http\Controllers;

use App\Enums\PaymentType;
use App\Enums\PaymentVerificationStatus;
use App\Http\Requests\Payment\StorePaymentRequest;
use App\Http\Requests\Payment\UpdatePaymentRequest;
use App\Http\Requests\Payment\VerifyPaymentRequest;
use App\Models\Contract;
use App\Models\Payment;
use App\Services\PaymentService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Controller ini menangani pembayaran termin proyek.
 */
class PaymentController extends Controller
{
    public function __construct(
        private readonly PaymentService $payments,
    ) {}

    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Payment::class);

        $filters = [
            'q' => $request->string('q')->toString(),
            'status' => $request->string('status')->toString(),
            'contract_id' => $request->string('contract_id')->toString(),
        ];

        $payments = Payment::query()
            ->with(['contract.project.company', 'contract.company', 'milestone'])
            ->when($filters['q'] !== '', function (Builder $query) use ($filters): void {
                $term = '%'.$filters['q'].'%';

                $query->where(function (Builder $query) use ($term): void {
                    $query->whereHas('contract', function (Builder $query) use ($term): void {
                        $query->where('contract_number', 'like', $term)
                            ->orWhereHas('project', fn (Builder $query) => $query->where('name', 'like', $term))
                            ->orWhereHas('company', fn (Builder $query) => $query->where('name', 'like', $term));
                    })->orWhereHas('milestone', fn (Builder $query) => $query->where('title', 'like', $term));
                });
            })
            ->when(
                $filters['status'] !== '' && PaymentVerificationStatus::tryFrom($filters['status']) !== null,
                fn (Builder $query) => $query->where('verification_status', $filters['status']),
            )
            ->when(
                $filters['contract_id'] !== '' && ctype_digit($filters['contract_id']),
                fn (Builder $query) => $query->where('contract_id', $filters['contract_id']),
            )
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(12)
            ->withQueryString()
            ->through(fn (Payment $payment) => $this->payments->payload($payment));

        return Inertia::render('Payments/Index', [
            'payments' => $payments,
            'filters' => $filters,
            'statuses' => PaymentVerificationStatus::options(),
            'paymentTypes' => PaymentType::options(),
            'contracts' => $this->contractOptions(),
            'storeUrl' => route('payments.store'),
            'openCreate' => $request->boolean('create'),
            'preselectedContractId' => $request->integer('contract_id') ?: null,
        ]);
    }

    public function store(StorePaymentRequest $request): RedirectResponse
    {
        $this->authorize('create', Payment::class);

        $this->payments->create($request->validated(), $request->user());

        return back()->with('success', __('messages.payment_created'));
    }

    public function update(UpdatePaymentRequest $request, Payment $payment): RedirectResponse
    {
        $this->authorize('update', $payment);

        $this->payments->update($payment, $request->validated());

        return back()->with('success', __('messages.payment_updated'));
    }

    public function verify(VerifyPaymentRequest $request, Payment $payment): RedirectResponse
    {
        $this->authorize('update', $payment);

        $this->payments->verify(
            $payment,
            PaymentVerificationStatus::from($request->validated('verification_status')),
            $request->user(),
        );

        return back()->with('success', __('messages.payment_verified'));
    }

    public function destroy(Payment $payment): RedirectResponse
    {
        $this->authorize('delete', $payment);

        $this->payments->delete($payment);

        return back()->with('success', __('messages.payment_deleted'));
    }

    public function proof(Payment $payment): BinaryFileResponse
    {
        $this->authorize('view', $payment);

        abort_unless(
            $payment->proof_file_url && Storage::disk('local')->exists($payment->proof_file_url),
            404,
        );

        return response()->file(Storage::disk('local')->path($payment->proof_file_url), [
            'Content-Disposition' => 'inline; filename="payment-proof-'.$payment->id.'"',
        ]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function contractOptions(): array
    {
        return Contract::query()
            ->with(['project:id,name', 'company:id,name', 'milestones:id,contract_id,sequence_no,title'])
            ->orderByDesc('created_at')
            ->get(['id', 'company_id', 'project_id', 'contract_number', 'status'])
            ->map(fn (Contract $contract) => [
                'id' => $contract->id,
                'contract_number' => $contract->contract_number,
                'status' => $contract->status->value,
                'status_label' => $contract->status->label(),
                'project_name' => $contract->project?->name,
                'company_name' => $contract->company?->name,
                'milestones' => $contract->milestones->map(fn ($milestone) => [
                    'id' => $milestone->id,
                    'sequence_no' => $milestone->sequence_no,
                    'title' => $milestone->title,
                ])->values()->all(),
            ])
            ->values()
            ->all();
    }
}
