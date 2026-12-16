<?php

namespace App\Http\Controllers;

use App\Enums\RetentionActivityType;
use App\Enums\RetentionStatus;
use App\Http\Requests\Retention\RetentionActivityRequest;
use App\Models\RetentionActivity;
use App\Services\RetentionService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Controller ini menangani daftar dan CRUD aktivitas retensi.
 */
class RetentionController extends Controller
{
    public function __construct(
        private readonly RetentionService $retentions,
    ) {}

    public function index(Request $request): Response
    {
        $this->authorize('viewAny', RetentionActivity::class);

        $tab = $request->string('tab')->toString();

        if (! in_array($tab, ['all', 'follow_up', 'done'], true)) {
            $tab = 'all';
        }

        $filters = [
            'tab' => $tab,
            'q' => $request->string('q')->toString(),
            'activity_type' => $request->string('activity_type')->toString(),
            'company_id' => $request->string('company_id')->toString(),
            'project_id' => $request->string('project_id')->toString(),
        ];

        $baseQuery = $this->filteredQuery($filters);

        $counts = [
            'all' => (clone $baseQuery)->count(),
            'follow_up' => (clone $baseQuery)
                ->where('status', RetentionStatus::TindakLanjut->value)
                ->count(),
            'done' => (clone $baseQuery)
                ->where('status', RetentionStatus::Selesai->value)
                ->count(),
        ];

        $query = match ($tab) {
            'follow_up' => (clone $baseQuery)
                ->where('status', RetentionStatus::TindakLanjut->value)
                ->orderByRaw('CASE WHEN next_follow_up_at IS NULL THEN 1 ELSE 0 END')
                ->orderBy('next_follow_up_at')
                ->orderByDesc('id'),
            'done' => (clone $baseQuery)
                ->where('status', RetentionStatus::Selesai->value)
                ->orderByDesc('activity_date')
                ->orderByDesc('id'),
            default => (clone $baseQuery)
                ->orderByDesc('activity_date')
                ->orderByDesc('id'),
        };

        $activities = $query
            ->with(['company', 'project', 'handledBy'])
            ->paginate(12)
            ->withQueryString()
            ->through(fn (RetentionActivity $activity) => $this->retentions->payload($activity));

        return Inertia::render('Retentions/Index', [
            'activities' => $activities,
            'filters' => $filters,
            'counts' => $counts,
            'companies' => $this->retentions->companyOptions(),
            'activityTypes' => RetentionActivityType::options(),
            'statuses' => RetentionStatus::options(),
            'storeUrl' => route('retentions.store'),
            'createUrl' => route('retentions.create'),
            'indexUrl' => route('retentions.index'),
            'openCreate' => $request->boolean('create'),
            'preselectedCompanyId' => $request->integer('company_id') ?: null,
            'preselectedProjectId' => $request->integer('project_id') ?: null,
        ]);
    }

    public function create(): RedirectResponse
    {
        $this->authorize('create', RetentionActivity::class);

        return redirect()->route('retentions.index', ['create' => 1]);
    }

    public function store(RetentionActivityRequest $request): RedirectResponse
    {
        $this->authorize('create', RetentionActivity::class);

        $this->retentions->create($request->validated(), $request->user());

        return back()->with('success', __('messages.retention_created'));
    }

    public function update(RetentionActivityRequest $request, RetentionActivity $retention): RedirectResponse
    {
        $this->authorize('update', $retention);

        $this->retentions->update($retention, $request->validated());

        return back()->with('success', __('messages.retention_updated'));
    }

    public function destroy(RetentionActivity $retention): RedirectResponse
    {
        $this->authorize('delete', $retention);

        $this->retentions->delete($retention);

        return back()->with('success', __('messages.retention_deleted'));
    }

    /**
     * @param  array<string, string>  $filters
     */
    private function filteredQuery(array $filters): Builder
    {
        return RetentionActivity::query()
            ->when(
                RetentionActivityType::tryFrom($filters['activity_type']) !== null,
                fn (Builder $query) => $query->where('activity_type', $filters['activity_type']),
            )
            ->when(
                $filters['company_id'] !== '' && ctype_digit($filters['company_id']),
                fn (Builder $query) => $query->where('company_id', $filters['company_id']),
            )
            ->when(
                $filters['project_id'] !== '' && ctype_digit($filters['project_id']),
                fn (Builder $query) => $query->where('project_id', $filters['project_id']),
            )
            ->when($filters['q'] !== '', function (Builder $query) use ($filters): void {
                $term = '%'.$filters['q'].'%';

                $query->where(function (Builder $query) use ($term): void {
                    $query->where('title', 'like', $term)
                        ->orWhere('notes', 'like', $term)
                        ->orWhereHas('company', fn (Builder $query) => $query->where('name', 'like', $term))
                        ->orWhereHas('project', fn (Builder $query) => $query->where('name', 'like', $term));
                });
            });
    }
}
