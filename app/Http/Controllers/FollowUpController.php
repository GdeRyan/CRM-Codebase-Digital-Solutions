<?php

namespace App\Http\Controllers;

use App\Enums\FollowUpStatus;
use App\Enums\FollowUpTopic;
use App\Enums\FollowUpTriggerMode;
use App\Http\Requests\FollowUp\FollowUpRequest;
use App\Models\Company;
use App\Models\FollowUp;
use App\Services\FollowUpService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Controller ini menangani daftar dan CRUD follow-up/meeting.
 */
class FollowUpController extends Controller
{
    public function __construct(
        private readonly FollowUpService $followUps,
    ) {}

    public function index(Request $request): Response
    {
        $this->authorize('viewAny', FollowUp::class);

        $tab = $request->string('tab')->toString();

        if (! in_array($tab, ['today', 'overdue', 'upcoming', 'history'], true)) {
            $tab = 'today';
        }

        $filters = [
            'tab' => $tab,
            'company_id' => $request->string('company_id')->toString(),
            'q' => $request->string('q')->toString(),
        ];

        $baseQuery = $this->filteredQuery($filters);

        $counts = [
            'today' => (clone $baseQuery)->today()->count(),
            'overdue' => (clone $baseQuery)->overdue()->count(),
            'upcoming' => (clone $baseQuery)->upcoming()->count(),
            'history' => (clone $baseQuery)->history()->count(),
        ];

        $query = match ($tab) {
            'overdue' => (clone $baseQuery)->overdue()->orderBy('scheduled_at'),
            'upcoming' => (clone $baseQuery)->upcoming()->orderBy('scheduled_at'),
            'history' => (clone $baseQuery)->history()->orderByDesc('scheduled_at'),
            default => (clone $baseQuery)->today()->orderBy('scheduled_at'),
        };

        $followUps = $query
            ->with([
                'company:id,name,status',
                'project:id,company_id,name',
                'handledBy:id,name',
                'pic:id,name,phone',
            ])
            ->paginate(12)
            ->withQueryString()
            ->through(fn (FollowUp $followUp) => $this->followUps->payload($followUp));

        return Inertia::render('FollowUps/Index', [
            'followUps' => $followUps,
            'filters' => $filters,
            'counts' => $counts,
            'companies' => $this->companyOptions(),
            'triggerModes' => FollowUpTriggerMode::options(),
            'topics' => FollowUpTopic::options(),
            'followUpStatuses' => FollowUpStatus::options(),
            'storeUrl' => route('follow-ups.store'),
            'createUrl' => route('follow-ups.create'),
            'indexUrl' => route('follow-ups.index'),
            'openCreate' => $request->boolean('create'),
            'preselectedCompanyId' => $request->integer('company_id') ?: null,
            'preselectedProjectId' => $request->integer('project_id') ?: null,
        ]);
    }

    public function create(): RedirectResponse
    {
        $this->authorize('create', FollowUp::class);

        return redirect()->route('follow-ups.index', ['create' => 1]);
    }

    public function store(FollowUpRequest $request): RedirectResponse
    {
        $this->authorize('create', FollowUp::class);

        $this->followUps->create($request->validated(), $request->user());

        return back()->with('success', __('messages.follow_up_created'));
    }

    public function update(FollowUpRequest $request, FollowUp $followUp): RedirectResponse
    {
        $this->authorize('update', $followUp);

        $this->followUps->update($followUp, $request->validated());

        return back()->with('success', __('messages.follow_up_updated'));
    }

    public function destroy(FollowUp $followUp): RedirectResponse
    {
        $this->authorize('delete', $followUp);

        $this->followUps->delete($followUp);

        return back()->with('success', __('messages.follow_up_deleted'));
    }

    /**
     * @param  array<string, string>  $filters
     */
    private function filteredQuery(array $filters): Builder
    {
        return FollowUp::query()
            ->when(
                $filters['company_id'] !== '' && ctype_digit($filters['company_id']),
                fn (Builder $query) => $query->where('company_id', $filters['company_id']),
            )
            ->when($filters['q'] !== '', function (Builder $query) use ($filters): void {
                $term = '%'.$filters['q'].'%';

                $query->where(function (Builder $query) use ($term): void {
                    $query->where('summary_notes', 'like', $term)
                        ->orWhereHas('company', fn (Builder $query) => $query->where('name', 'like', $term))
                        ->orWhereHas('project', fn (Builder $query) => $query->where('name', 'like', $term));
                });
            });
    }

    /**
     * Pilihan perusahaan beserta proyek dan PIC untuk form follow-up.
     *
     * @return array<int, array<string, mixed>>
     */
    private function companyOptions(): array
    {
        return Company::query()
            ->with([
                'pics' => fn ($query) => $query
                    ->where('is_active', true)
                    ->orderByDesc('is_primary')
                    ->orderBy('name')
                    ->select('id', 'company_id', 'name', 'position', 'phone', 'is_primary'),
                'projects' => fn ($query) => $query
                    ->orderByDesc('created_at')
                    ->select('id', 'company_id', 'name'),
            ])
            ->orderBy('name')
            ->get(['id', 'name', 'status'])
            ->map(fn (Company $company) => [
                'id' => $company->id,
                'name' => $company->name,
                'status' => $company->status->value,
                'status_label' => $company->status->label(),
                'pics' => $company->pics->map(fn ($pic) => [
                    'id' => $pic->id,
                    'name' => $pic->name,
                    'position' => $pic->position,
                    'phone' => $pic->phone,
                ])->values()->all(),
                'projects' => $company->projects->map(fn ($project) => [
                    'id' => $project->id,
                    'name' => $project->name,
                ])->values()->all(),
            ])
            ->values()
            ->all();
    }
}
