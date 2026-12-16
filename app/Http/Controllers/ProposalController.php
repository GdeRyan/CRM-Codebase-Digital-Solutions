<?php

namespace App\Http\Controllers;

use App\Enums\ProposalStatus;
use App\Http\Requests\Proposal\StoreProposalRequest;
use App\Http\Requests\Proposal\UpdateProposalRequest;
use App\Http\Requests\Proposal\UpdateProposalStatusRequest;
use App\Models\Project;
use App\Models\Proposal;
use App\Services\ProposalPdfService;
use App\Services\ProposalService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Controller ini menangani dokumen proposal dan versinya.
 */
class ProposalController extends Controller
{
    public function __construct(
        private readonly ProposalService $proposals,
        private readonly ProposalPdfService $pdf,
    ) {}

    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Proposal::class);

        $filters = [
            'q' => $request->string('q')->toString(),
            'status' => $request->string('status')->toString(),
            'project_id' => $request->string('project_id')->toString(),
        ];

        $proposals = Proposal::query()
            ->with(['project.company.primaryPic', 'uploadedBy:id,name'])
            ->when($filters['q'] !== '', function (Builder $query) use ($filters): void {
                $term = '%'.$filters['q'].'%';

                $query->where(function (Builder $query) use ($term): void {
                    $query->where('version_label', 'like', $term)
                        ->orWhere('revision_notes', 'like', $term)
                        ->orWhereHas('project', fn (Builder $query) => $query->where('name', 'like', $term))
                        ->orWhereHas(
                            'project.company',
                            fn (Builder $query) => $query->where('name', 'like', $term),
                        );
                });
            })
            ->when(
                $filters['status'] !== '' && ProposalStatus::tryFrom($filters['status']) !== null,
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
            ->through(fn (Proposal $proposal) => $this->proposals->payload($proposal));

        return Inertia::render('Proposals/Index', [
            'proposals' => $proposals,
            'filters' => $filters,
            'statuses' => ProposalStatus::options(),
            'projects' => Project::query()
                ->with('company:id,name')
                ->withSum('features', 'feature_cost')
                ->orderByDesc('created_at')
                ->get(['id', 'company_id', 'name'])
                ->map(fn (Project $project) => [
                    'id' => $project->id,
                    'name' => $project->name,
                    'company_id' => $project->company_id,
                    'company_name' => $project->company?->name,
                    'estimated_cost' => (float) ($project->features_sum_feature_cost ?? 0),
                ])
                ->values()
                ->all(),
            'storeUrl' => route('proposals.store'),
            'openCreate' => $request->boolean('create'),
            'preselectedProjectId' => $request->integer('project_id') ?: null,
        ]);
    }

    public function create(): RedirectResponse
    {
        $this->authorize('create', Proposal::class);

        return redirect()->route('proposals.index', ['create' => 1]);
    }

    public function store(StoreProposalRequest $request): RedirectResponse
    {
        $this->authorize('create', Proposal::class);

        $this->proposals->create($request->validated(), $request->user());

        $query = $request->filled('project_id') ? ['project_id' => $request->integer('project_id')] : [];

        return redirect()
            ->route('proposals.index', $query)
            ->with('success', __('messages.proposal_created'));
    }

    public function update(UpdateProposalRequest $request, Proposal $proposal): RedirectResponse
    {
        $this->authorize('update', $proposal);

        $this->proposals->update($proposal, $request->validated());

        return back()->with('success', __('messages.proposal_updated'));
    }

    public function updateStatus(UpdateProposalStatusRequest $request, Proposal $proposal): RedirectResponse
    {
        $this->authorize('update', $proposal);

        $this->proposals->updateStatus(
            $proposal,
            ProposalStatus::from($request->validated('status')),
            $request->validated('revision_notes'),
            $request->user(),
        );

        return back()->with('success', __('messages.proposal_status_updated'));
    }

    public function destroy(Proposal $proposal): RedirectResponse
    {
        $this->authorize('delete', $proposal);

        $this->proposals->delete($proposal);

        return back()->with('success', __('messages.proposal_deleted'));
    }

    public function file(Proposal $proposal): BinaryFileResponse
    {
        $this->authorize('view', $proposal);

        abort_unless(
            $proposal->file_url && Storage::disk('local')->exists($proposal->file_url),
            404,
        );

        return response()->file(Storage::disk('local')->path($proposal->file_url), [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="proposal-'.$proposal->version_label.'.pdf"',
        ]);
    }

    public function pdf(Proposal $proposal): HttpResponse
    {
        $this->authorize('view', $proposal);

        $content = $this->pdf->generate($proposal);
        $filename = 'proposal-'.str_replace(['/', ' '], '-', $proposal->version_label).'.pdf';

        return response($content, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$filename.'"',
        ]);
    }
}
