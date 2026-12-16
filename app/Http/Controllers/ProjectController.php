<?php

namespace App\Http\Controllers;

use App\Enums\CompanyStatus;
use App\Enums\FeatureChangeOrigin;
use App\Enums\FeaturePriority;
use App\Enums\FeatureStatus;
use App\Enums\FollowUpStatus;
use App\Enums\FollowUpTopic;
use App\Enums\FollowUpTriggerMode;
use App\Enums\RetentionActivityType;
use App\Enums\RetentionStatus;
use App\Enums\ServiceType;
use App\Http\Requests\Project\StoreProjectRequest;
use App\Models\Company;
use App\Models\CompanyPic;
use App\Models\ComplexityRate;
use App\Models\FollowUp;
use App\Models\Project;
use App\Models\ProjectFeatureLog;
use App\Models\RetentionActivity;
use App\Services\FollowUpService;
use App\Services\ProjectFeatureService;
use App\Services\ProjectService;
use App\Services\ProposalService;
use App\Services\RetentionService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Controller ini menangani daftar dan pembuatan proyek perusahaan.
 */
class ProjectController extends Controller
{
    public function __construct(
        private readonly ProjectService $projects,
        private readonly FollowUpService $followUps,
        private readonly ProposalService $proposalService,
        private readonly ProjectFeatureService $projectFeatures,
        private readonly RetentionService $retentions,
    ) {}

    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Project::class);

        $filters = [
            'q' => $request->string('q')->toString(),
            'status' => $request->string('status')->toString(),
            'company_id' => $request->string('company_id')->toString(),
        ];

        $projects = Project::query()
            ->with(['company:id,name,sector,status'])
            ->when($filters['q'] !== '', function (Builder $query) use ($filters): void {
                $term = '%'.$filters['q'].'%';

                $query->where(function (Builder $query) use ($term): void {
                    $query->where('name', 'like', $term)
                        ->orWhere('description', 'like', $term)
                        ->orWhereHas('company', function (Builder $query) use ($term): void {
                            $query->where('name', 'like', $term);
                        });
                });
            })
            ->when(
                $filters['status'] !== '' && CompanyStatus::tryFrom($filters['status']) !== null,
                fn (Builder $query) => $query->whereHas(
                    'company',
                    fn (Builder $query) => $query->where('status', $filters['status']),
                ),
            )
            ->when(
                $filters['company_id'] !== '' && ctype_digit($filters['company_id']),
                fn (Builder $query) => $query->where('company_id', $filters['company_id']),
            )
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(12)
            ->withQueryString()
            ->through(fn (Project $project) => $this->projectPayload($project));

        return Inertia::render('Projects/Index', [
            'projects' => $projects,
            'filters' => $filters,
            'companies' => Company::query()
                ->orderBy('name')
                ->get(['id', 'name', 'sector']),
            'statuses' => CompanyStatus::options(),
            'serviceTypes' => ServiceType::options(),
            'storeUrl' => route('projects.store'),
            'createUrl' => route('projects.create'),
            'openCreate' => $request->boolean('create'),
            'preselectedCompanyId' => $request->integer('company_id') ?: null,
        ]);
    }

    public function create(): RedirectResponse
    {
        $this->authorize('create', Project::class);

        return redirect()->route('projects.index', ['create' => 1]);
    }

    public function store(StoreProjectRequest $request): RedirectResponse
    {
        $this->authorize('create', Project::class);

        $this->projects->create($request->validated(), $request->user());

        return redirect()
            ->route('projects.index')
            ->with('success', __('messages.project_created'));
    }

    public function show(Project $project): Response
    {
        $this->authorize('view', $project);

        $project->load([
            'company.statusLogs.changedBy',
            'company.pics',
            'company.projects',
            'followUps.company',
            'followUps.project',
            'followUps.handledBy',
            'followUps.pic',
            'proposals.project.company.primaryPic',
            'proposals.uploadedBy',
            'features.complexityRate',
            'features.rules',
        ]);

        $followUps = $project->followUps
            ->sortByDesc('scheduled_at')
            ->values()
            ->map(fn (FollowUp $followUp) => $this->followUps->payload($followUp))
            ->all();

        $proposals = $project->proposals
            ->sortByDesc('created_at')
            ->values()
            ->map(fn ($proposal) => $this->proposalService->payload($proposal))
            ->all();

        $features = $project->features
            ->map(fn ($feature) => $this->projectFeatures->payload($feature))
            ->values()
            ->all();

        $retentionActivities = RetentionActivity::query()
            ->where('project_id', $project->id)
            ->with(['company', 'project', 'handledBy'])
            ->orderByDesc('activity_date')
            ->orderByDesc('id')
            ->get()
            ->map(fn (RetentionActivity $activity) => $this->retentions->payload($activity))
            ->all();

        $featureLogs = ProjectFeatureLog::query()
            ->with(['feature', 'changedBy'])
            ->whereIn('feature_id', $project->features->pluck('id'))
            ->orderByDesc('changed_at')
            ->orderByDesc('id')
            ->limit(50)
            ->get()
            ->map(fn (ProjectFeatureLog $log) => $this->projectFeatures->logPayload($log))
            ->values()
            ->all();

        return Inertia::render('Projects/Show', [
            'project' => $this->projectPayload($project),
            'company' => [
                'id' => $project->company->id,
                'name' => $project->company->name,
                'sector' => $project->company->sector,
                'status' => $project->company->status->value,
                'status_label' => $project->company->status->label(),
                'show_url' => route('clients.show', $project->company_id),
            ],
            'histories' => $project->company->statusLogs
                ->map(fn ($log) => [
                    'id' => $log->id,
                    'from_status_label' => $log->from_status?->label(),
                    'to_status' => $log->to_status->value,
                    'to_status_label' => $log->to_status->label(),
                    'trigger_source_label' => $log->trigger_source->label(),
                    'reason' => $log->reason,
                    'changed_by' => $log->changedBy?->name,
                    'changed_at' => $log->changed_at?->toIso8601String(),
                ])
                ->values()
                ->all(),
            'followUps' => $followUps,
            'followUpCompanies' => [[
                'id' => $project->company->id,
                'name' => $project->company->name,
                'status' => $project->company->status->value,
                'status_label' => $project->company->status->label(),
                'pics' => $project->company->pics
                    ->where('is_active', true)
                    ->sortByDesc('is_primary')
                    ->values()
                    ->map(fn (CompanyPic $pic) => [
                        'id' => $pic->id,
                        'name' => $pic->name,
                        'position' => $pic->position,
                        'phone' => $pic->phone,
                    ])->all(),
                'projects' => $project->company->projects
                    ->sortByDesc('created_at')
                    ->values()
                    ->map(fn (Project $item) => [
                        'id' => $item->id,
                        'name' => $item->name,
                    ])->all(),
            ]],
            'triggerModes' => FollowUpTriggerMode::options(),
            'topics' => FollowUpTopic::options(),
            'followUpStatuses' => FollowUpStatus::options(),
            'followUpStoreUrl' => route('follow-ups.store'),
            'retentionActivities' => $retentionActivities,
            'retentionCompanies' => $project->company->status === CompanyStatus::Retensi
                ? [$this->retentions->companyOption($project->company)]
                : [],
            'retentionTypes' => RetentionActivityType::options(),
            'retentionStatuses' => RetentionStatus::options(),
            'retentionStoreUrl' => route('retentions.store'),
            'proposals' => $proposals,
            'proposalIndexUrl' => route('proposals.index'),
            'features' => $features,
            'featureLogs' => $featureLogs,
            'estimatedFeatureCost' => (float) $project->features->sum('feature_cost'),
            'complexityRates' => ComplexityRate::query()
                ->orderBy('id')
                ->get()
                ->map(fn (ComplexityRate $rate) => [
                    'id' => $rate->id,
                    'level_name' => $rate->level_name,
                    'label' => __('enums.complexity_level.'.$rate->level_name),
                    'default_cost' => (float) $rate->default_cost,
                    'is_active' => $rate->is_active,
                ])
                ->values()
                ->all(),
            'featurePriorities' => FeaturePriority::options(),
            'featureStatuses' => FeatureStatus::options(),
            'featureChangeOrigins' => FeatureChangeOrigin::options(),
            'featureStoreUrl' => route('project-features.store', $project),
            'indexUrl' => route('projects.index'),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function projectPayload(Project $project): array
    {
        return [
            'id' => $project->id,
            'company_id' => $project->company_id,
            'company' => $project->company ? [
                'id' => $project->company->id,
                'name' => $project->company->name,
                'sector' => $project->company->sector,
                'status' => $project->company->status->value,
                'status_label' => $project->company->status->label(),
            ] : null,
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
