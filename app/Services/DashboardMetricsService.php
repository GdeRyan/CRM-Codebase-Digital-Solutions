<?php

namespace App\Services;

use App\Enums\CompanyStatus;
use App\Enums\RetentionStatus;
use App\Models\Company;
use App\Models\CompanyStatusLog;
use App\Models\Contract;
use App\Models\FollowUp;
use App\Models\Project;
use App\Models\ProjectFeature;
use App\Models\RetentionActivity;
use App\Models\Source;

/**
 * Service ini menghitung metrik dan analitik dashboard.
 */
class DashboardMetricsService
{
    public function __construct(
        private readonly FollowUpService $followUps,
        private readonly RetentionService $retentions,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function metrics(): array
    {
        $today = today();

        $stats = [
            'companies' => Company::count(),
            'projects' => Project::count(),
            'active_projects' => Project::query()->whereNull('final_outcome')->count(),
            'new_companies_this_month' => Company::query()
                ->whereBetween('created_at', [
                    $today->copy()->startOfMonth(),
                    $today->copy()->endOfMonth(),
                ])
                ->count(),
            'deal_this_month' => Project::query()
                ->where('final_outcome', 'deal')
                ->whereBetween('decided_at', [
                    $today->copy()->startOfMonth(),
                    $today->copy()->endOfMonth(),
                ])
                ->count(),
            'lost_this_month' => Project::query()
                ->whereIn('final_outcome', ['lost', 'batal'])
                ->whereBetween('decided_at', [
                    $today->copy()->startOfMonth(),
                    $today->copy()->endOfMonth(),
                ])
                ->count(),
            'follow_ups_today' => FollowUp::today()->count(),
            'follow_ups_overdue' => FollowUp::overdue()->count(),
        ];

        $analytics = $this->analytics();

        $statusCounts = Company::query()
            ->selectRaw('status, COUNT(*) as aggregate_count')
            ->groupBy('status')
            ->pluck('aggregate_count', 'status');

        $companyStatuses = collect(CompanyStatus::cases())
            ->map(fn (CompanyStatus $status) => [
                'status' => $status->value,
                'label' => $status->label(),
                'count' => (int) ($statusCounts[$status->value] ?? 0),
            ])
            ->values();

        $followUpRelations = [
            'company:id,name,status',
            'project:id,company_id,name',
            'handledBy:id,name',
            'pic:id,name,phone',
        ];

        return [
            'stats' => $stats,
            'analytics' => $analytics,
            'sourceAnalysis' => $this->sourceAnalysis(),
            'companyStatuses' => $companyStatuses,
            'followUpsToday' => FollowUp::today()
                ->with($followUpRelations)
                ->orderBy('scheduled_at')
                ->limit(5)
                ->get()
                ->map(fn (FollowUp $followUp) => $this->followUps->payload($followUp))
                ->values(),
            'followUpsOverdue' => FollowUp::overdue()
                ->with($followUpRelations)
                ->orderBy('scheduled_at')
                ->limit(5)
                ->get()
                ->map(fn (FollowUp $followUp) => $this->followUps->payload($followUp))
                ->values(),
            'retentionSummary' => $this->retentionSummary(),
            'retentionFollowUps' => $this->retentionFollowUps(),
            'activity' => $this->activity(),
        ];
    }

    /**
     * @return array<string, int>
     */
    private function retentionSummary(): array
    {
        $followUpQuery = RetentionActivity::query()
            ->where('status', RetentionStatus::TindakLanjut->value)
            ->whereNotNull('next_follow_up_at');

        return [
            'clients' => Company::query()
                ->where('status', CompanyStatus::Retensi->value)
                ->count(),
            'projects' => Project::query()
                ->whereHas(
                    'company',
                    fn ($query) => $query->where('status', CompanyStatus::Retensi->value),
                )
                ->count(),
            'follow_ups' => (clone $followUpQuery)->count(),
            'overdue' => (clone $followUpQuery)
                ->whereDate('next_follow_up_at', '<', today())
                ->count(),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function retentionFollowUps(): array
    {
        return RetentionActivity::query()
            ->where('status', RetentionStatus::TindakLanjut->value)
            ->whereNotNull('next_follow_up_at')
            ->whereDate('next_follow_up_at', '<=', today()->addDays(7))
            ->with(['company', 'project', 'handledBy'])
            ->orderBy('next_follow_up_at')
            ->orderBy('id')
            ->limit(5)
            ->get()
            ->map(fn (RetentionActivity $activity) => $this->retentions->payload($activity))
            ->values()
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function analytics(): array
    {
        $openFeatures = ProjectFeature::query()
            ->whereHas('project', fn ($query) => $query->whereNull('final_outcome'))
            ->with('project.company:id,status')
            ->get();

        $weights = [
            CompanyStatus::Baru->value => 0.1,
            CompanyStatus::FollowUp->value => 0.35,
            CompanyStatus::Proposal->value => 0.6,
            CompanyStatus::Aktif->value => 0.9,
            CompanyStatus::Retensi->value => 1.0,
        ];

        $pipelineValue = (float) $openFeatures->sum('feature_cost');
        $weightedPipeline = (float) $openFeatures->sum(function (ProjectFeature $feature) use ($weights): float {
            $status = $feature->project?->company?->status?->value;

            return (float) $feature->feature_cost * ($weights[$status] ?? 0.1);
        });

        $dealsTotal = Project::query()->where('final_outcome', 'deal')->count();
        $lostTotal = Project::query()->whereIn('final_outcome', ['lost', 'batal'])->count();
        $decidedTotal = $dealsTotal + $lostTotal;

        $activeContractValue = (float) Contract::query()
            ->whereIn('status', ['aktif', 'selesai'])
            ->sum('base_contract_value');

        return [
            'pipeline_value' => $pipelineValue,
            'weighted_pipeline_value' => $weightedPipeline,
            'win_rate' => $decidedTotal > 0 ? round(($dealsTotal / $decidedTotal) * 100, 1) : 0.0,
            'deals_total' => $dealsTotal,
            'lost_total' => $lostTotal,
            'active_contract_value' => $activeContractValue,
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function sourceAnalysis(): array
    {
        $companyCounts = Company::query()
            ->selectRaw("source_id, COUNT(*) as companies_count, SUM(CASE WHEN status IN ('aktif', 'retensi') THEN 1 ELSE 0 END) as deal_count")
            ->groupBy('source_id')
            ->get()
            ->keyBy('source_id');

        $contractValues = Contract::query()
            ->whereIn('status', ['aktif', 'selesai'])
            ->with('company:id,source_id')
            ->get()
            ->groupBy(fn (Contract $contract) => $contract->company?->source_id)
            ->map(fn ($contracts) => (float) $contracts->sum('base_contract_value'));

        return Source::query()
            ->orderBy('sort_order')
            ->get(['id', 'name'])
            ->map(function (Source $source) use ($companyCounts, $contractValues): array {
                $row = $companyCounts->get($source->id);

                return [
                    'id' => $source->id,
                    'name' => $source->name,
                    'companies_count' => (int) ($row?->companies_count ?? 0),
                    'deal_count' => (int) ($row?->deal_count ?? 0),
                    'contract_value' => (float) ($contractValues->get($source->id) ?? 0),
                ];
            })
            ->filter(fn (array $source) => $source['companies_count'] > 0)
            ->sortByDesc('contract_value')
            ->values()
            ->all();
    }

    /**
     * Gabungkan aktivitas status klien dan proyek baru.
     *
     * @return array<int, array<string, mixed>>
     */
    private function activity(): array
    {
        $companyLogs = CompanyStatusLog::query()
            ->with(['company:id,name', 'changedBy:id,name'])
            ->orderByDesc('changed_at')
            ->orderByDesc('id')
            ->limit(8)
            ->get()
            ->map(fn (CompanyStatusLog $log) => [
                'type' => 'company_status',
                'title' => __('messages.timeline_company_status_changed', [
                    'from' => $log->from_status?->label() ?? __('messages.status_initial'),
                    'to' => $log->to_status->label(),
                ]),
                'description' => $log->trigger_source->label(),
                'company' => $log->company?->name,
                'project' => null,
                'user' => $log->changedBy?->name,
                'at' => $log->changed_at?->toIso8601String(),
            ]);

        $projectLogs = Project::query()
            ->with(['company:id,name', 'creator:id,name'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(8)
            ->get()
            ->map(fn (Project $project) => [
                'type' => 'project_created',
                'title' => __('messages.timeline_project_created', [
                    'project' => $project->name,
                ]),
                'description' => $project->service_type->label(),
                'company' => $project->company?->name,
                'project' => $project->name,
                'user' => $project->creator?->name,
                'at' => $project->created_at?->toIso8601String(),
            ]);

        return $companyLogs
            ->concat($projectLogs)
            ->sortByDesc('at')
            ->take(8)
            ->values()
            ->all();
    }
}
