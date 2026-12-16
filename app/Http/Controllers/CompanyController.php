<?php

namespace App\Http\Controllers;

use App\Enums\CompanyStatus;
use App\Enums\FollowUpStatus;
use App\Enums\FollowUpTopic;
use App\Enums\FollowUpTriggerMode;
use App\Enums\RetentionActivityType;
use App\Enums\RetentionStatus;
use App\Http\Requests\Company\CheckCompanyDuplicateRequest;
use App\Http\Requests\Company\StoreCompanyRequest;
use App\Http\Requests\Company\UpdateCompanyRequest;
use App\Models\Company;
use App\Models\CompanyPic;
use App\Models\FollowUp;
use App\Models\Project;
use App\Models\RetentionActivity;
use App\Models\Source;
use App\Services\CompanyDuplicateChecker;
use App\Services\CompanyService;
use App\Services\FollowUpService;
use App\Services\RetentionService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Controller ini menangani CRUD perusahaan klien.
 */
class CompanyController extends Controller
{
    public function __construct(
        private readonly CompanyService $companies,
        private readonly CompanyDuplicateChecker $duplicates,
        private readonly FollowUpService $followUps,
        private readonly RetentionService $retentions,
    ) {}

    public function index(Request $request): Response
    {
        return $this->indexResponse($request);
    }

    public function create(Request $request): Response
    {
        $this->authorize('create', Company::class);

        return $this->indexResponse($request, true);
    }

    public function checkDuplicate(CheckCompanyDuplicateRequest $request): JsonResponse
    {
        $this->authorize('create', Company::class);

        try {
            $this->duplicates->ensureUnique($request->validated());
        } catch (ValidationException $exception) {
            return response()->json([
                'message' => $exception->getMessage(),
                'errors' => $exception->errors(),
            ], 422);
        }

        return response()->json(['valid' => true]);
    }

    public function store(StoreCompanyRequest $request): RedirectResponse
    {
        $this->authorize('create', Company::class);

        $this->companies->create($request->validated(), $request->user());

        return redirect()
            ->route('clients.index')
            ->with('success', __('messages.company_created'));
    }

    public function show(Company $company): Response
    {
        $this->authorize('view', $company);

        $company->load([
            'primaryPic',
            'pics',
            'source',
            'projects',
            'statusLogs.changedBy',
            'followUps.company',
            'followUps.project',
            'followUps.handledBy',
            'followUps.pic',
        ]);

        $followUps = $company->followUps
            ->sortByDesc('scheduled_at')
            ->values()
            ->map(fn (FollowUp $followUp) => $this->followUps->payload($followUp))
            ->all();

        $retentionActivities = RetentionActivity::query()
            ->where('company_id', $company->id)
            ->with(['company', 'project', 'handledBy'])
            ->orderByDesc('activity_date')
            ->orderByDesc('id')
            ->get()
            ->map(fn (RetentionActivity $activity) => $this->retentions->payload($activity))
            ->all();

        return Inertia::render('Clients/Show', [
            'company' => [
                'id' => $company->id,
                'name' => $company->name,
                'sector' => $company->sector,
                'address' => $company->address,
                'website' => $company->website,
                'phone' => $company->phone,
                'email' => $company->email,
                'source' => $company->source?->name,
                'status' => $company->status->value,
                'status_label' => $company->status->label(),
                'created_at' => $company->created_at?->toIso8601String(),
            ],
            'pics' => $company->pics
                ->sortByDesc('is_primary')
                ->values()
                ->map(fn (CompanyPic $pic) => [
                    'id' => $pic->id,
                    'name' => $pic->name,
                    'position' => $pic->position,
                    'phone' => $pic->phone,
                    'email' => $pic->email,
                    'is_primary' => $pic->is_primary,
                    'is_active' => $pic->is_active,
                    'primary_url' => route('pics.primary', $pic),
                    'update_url' => route('pics.update', $pic),
                    'delete_url' => route('pics.destroy', $pic),
                ])
                ->all(),
            'projects' => $company->projects
                ->sortByDesc('created_at')
                ->values()
                ->map(fn (Project $project) => $this->projectPayload($project))
                ->all(),
            'statusLogs' => $company->statusLogs->map(fn ($log) => [
                'id' => $log->id,
                'from_status' => $log->from_status?->value,
                'from_status_label' => $log->from_status?->label(),
                'to_status' => $log->to_status->value,
                'to_status_label' => $log->to_status->label(),
                'trigger_source' => $log->trigger_source->value,
                'trigger_source_label' => $log->trigger_source->label(),
                'reason' => $log->reason,
                'changed_by' => $log->changedBy?->name,
                'changed_at' => $log->changed_at?->toIso8601String(),
            ])->all(),
            'statuses' => CompanyStatus::options(),
            'statusUpdateUrl' => route('clients.status.update', $company),
            'followUps' => $followUps,
            'followUpCompanies' => [[
                'id' => $company->id,
                'name' => $company->name,
                'status' => $company->status->value,
                'status_label' => $company->status->label(),
                'pics' => $company->pics
                    ->where('is_active', true)
                    ->sortByDesc('is_primary')
                    ->values()
                    ->map(fn (CompanyPic $pic) => [
                        'id' => $pic->id,
                        'name' => $pic->name,
                        'position' => $pic->position,
                        'phone' => $pic->phone,
                    ])->all(),
                'projects' => $company->projects
                    ->sortByDesc('created_at')
                    ->values()
                    ->map(fn (Project $project) => [
                        'id' => $project->id,
                        'name' => $project->name,
                    ])->all(),
            ]],
            'triggerModes' => FollowUpTriggerMode::options(),
            'topics' => FollowUpTopic::options(),
            'followUpStatuses' => FollowUpStatus::options(),
            'followUpStoreUrl' => route('follow-ups.store'),
            'retentionActivities' => $retentionActivities,
            'retentionCompanies' => $company->status === CompanyStatus::Retensi
                ? [$this->retentions->companyOption($company)]
                : [],
            'retentionTypes' => RetentionActivityType::options(),
            'retentionStatuses' => RetentionStatus::options(),
            'retentionStoreUrl' => route('retentions.store'),
            'picStoreUrl' => route('pics.store', $company),
            'projectStoreUrl' => route('projects.store'),
            'projectIndexUrl' => route('projects.index'),
            'editUrl' => route('clients.edit', $company),
            'deleteUrl' => route('clients.destroy', $company),
            'indexUrl' => route('clients.index'),
        ]);
    }

    public function edit(Company $company): Response
    {
        $this->authorize('update', $company);

        return Inertia::render('Clients/Edit', [
            'company' => [
                'id' => $company->id,
                'name' => $company->name,
                'sector' => $company->sector,
                'address' => $company->address,
                'website' => $company->website,
                'phone' => $company->phone,
                'email' => $company->email,
                'source_id' => $company->source_id,
            ],
            'sources' => Source::active()->get(['id', 'name']),
            'updateUrl' => route('clients.update', $company),
            'checkDuplicateUrl' => route('clients.check-duplicate'),
            'showUrl' => route('clients.show', $company),
            'indexUrl' => route('clients.index'),
        ]);
    }

    public function update(UpdateCompanyRequest $request, Company $company): RedirectResponse
    {
        $this->authorize('update', $company);

        $this->companies->update($company, $request->validated(), $request->user());

        return redirect()
            ->route('clients.show', $company)
            ->with('success', __('messages.company_updated'));
    }

    public function destroy(Company $company): RedirectResponse
    {
        $this->authorize('delete', $company);

        $this->companies->delete($company);

        return redirect()
            ->route('clients.index')
            ->with('success', __('messages.company_deleted'));
    }

    /**
     * Susun halaman index yang juga dipakai untuk membuka dialog tambah klien.
     */
    private function indexResponse(Request $request, bool $openCreate = false): Response
    {
        $this->authorize('viewAny', Company::class);

        $filters = [
            'q' => $request->string('q')->toString(),
            'status' => $request->string('status')->toString(),
            'source_id' => $request->string('source_id')->toString(),
        ];

        $perPage = 25;
        $rowNumber = (max(1, $request->integer('page', 1)) - 1) * $perPage;

        $companies = Company::query()
            ->with(['primaryPic:id,company_id,name,position,phone,email,is_primary', 'source:id,name'])
            ->withCount('projects')
            ->when($filters['q'] !== '', function (Builder $query) use ($filters): void {
                $term = '%'.$filters['q'].'%';

                $query->where(function (Builder $query) use ($term): void {
                    $query->where('name', 'like', $term)
                        ->orWhere('sector', 'like', $term)
                        ->orWhere('address', 'like', $term)
                        ->orWhere('email', 'like', $term)
                        ->orWhere('phone', 'like', $term)
                        ->orWhereHas('pics', function (Builder $query) use ($term): void {
                            $query->where('name', 'like', $term)
                                ->orWhere('phone', 'like', $term)
                                ->orWhere('email', 'like', $term);
                        });
                });
            })
            ->when(
                $filters['status'] !== '' && CompanyStatus::tryFrom($filters['status']) !== null,
                fn (Builder $query) => $query->where('status', $filters['status']),
            )
            ->when($filters['source_id'] !== '', function (Builder $query) use ($filters): void {
                $query->where('source_id', $filters['source_id']);
            })
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString()
            ->through(function (Company $company) use (&$rowNumber): array {
                $rowNumber++;
                $row = $this->companyListItem($company);
                $row['row_number'] = $rowNumber;

                return $row;
            });

        return Inertia::render('Clients/Index', [
            'companies' => $companies,
            'filters' => $filters,
            'sources' => Source::active()->get(['id', 'name']),
            'statuses' => CompanyStatus::options(),
            'openCreate' => $openCreate,
            'storeUrl' => route('clients.store'),
            'checkDuplicateUrl' => route('clients.check-duplicate'),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function companyListItem(Company $company): array
    {
        return [
            'id' => $company->id,
            'name' => $company->name,
            'sector' => $company->sector,
            'address' => $company->address,
            'website' => $company->website,
            'phone' => $company->phone,
            'email' => $company->email,
            'source' => $company->source?->name,
            'status' => $company->status->value,
            'status_label' => $company->status->label(),
            'primary_pic' => $company->primaryPic ? [
                'name' => $company->primaryPic->name,
                'position' => $company->primaryPic->position,
                'phone' => $company->primaryPic->phone,
                'email' => $company->primaryPic->email,
            ] : null,
            'projects_count' => $company->projects_count,
            'created_at' => $company->created_at?->toIso8601String(),
            'show_url' => route('clients.show', $company),
            'edit_url' => route('clients.edit', $company),
            'delete_url' => route('clients.destroy', $company),
            'project_create_url' => route('projects.index', [
                'company_id' => $company->id,
                'create' => 1,
            ]),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function projectPayload(Project $project): array
    {
        return [
            'id' => $project->id,
            'company_id' => $project->company_id,
            'name' => $project->name,
            'description' => $project->description,
            'service_type' => $project->service_type->value,
            'service_type_label' => $project->service_type->label(),
            'deadline' => $project->deadline?->toDateString(),
            'problem_solved' => $project->problem_solved,
            'required_features' => $project->required_features,
            'business_rules' => $project->business_rules,
            'final_outcome' => $project->final_outcome?->value,
            'final_outcome_label' => $project->final_outcome?->label(),
            'outcome_reason' => $project->outcome_reason,
            'decided_at' => $project->decided_at?->toIso8601String(),
            'created_at' => $project->created_at?->toIso8601String(),
            'show_url' => route('projects.show', $project),
        ];
    }
}
