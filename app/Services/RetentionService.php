<?php

namespace App\Services;

use App\Enums\CompanyStatus;
use App\Enums\RetentionStatus;
use App\Models\Company;
use App\Models\Project;
use App\Models\RetentionActivity;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Service ini mengatur aktivitas retensi dan monitoring pasca-proyek.
 */
class RetentionService
{
    /**
     * @throws ValidationException
     */
    public function create(array $data, User $user): RetentionActivity
    {
        return DB::transaction(function () use ($data, $user): RetentionActivity {
            $company = Company::query()->lockForUpdate()->findOrFail($data['company_id']);
            $this->ensureRetensi($company);

            $projectId = $this->resolveProject($company, $data['project_id'] ?? null);
            [$activityDate, $nextFollowUp, $status] = $this->resolveDates($data);

            $activity = RetentionActivity::create([
                'company_id' => $company->id,
                'project_id' => $projectId,
                'handled_by' => $user->id,
                'activity_type' => $data['activity_type'],
                'title' => trim((string) $data['title']),
                'notes' => $this->nullable($data['notes'] ?? null),
                'activity_date' => $activityDate,
                'status' => $status->value,
                'next_follow_up_at' => $nextFollowUp,
            ]);

            return $activity->load($this->relations());
        });
    }

    /**
     * @throws ValidationException
     */
    public function update(RetentionActivity $activity, array $data): RetentionActivity
    {
        return DB::transaction(function () use ($activity, $data): RetentionActivity {
            $company = Company::query()->lockForUpdate()->findOrFail($data['company_id']);

            if ($company->id !== $activity->company_id) {
                $this->ensureRetensi($company);
            }

            $projectId = $this->resolveProject($company, $data['project_id'] ?? null);
            [$activityDate, $nextFollowUp, $status] = $this->resolveDates($data);

            $activity->update([
                'company_id' => $company->id,
                'project_id' => $projectId,
                'activity_type' => $data['activity_type'],
                'title' => trim((string) $data['title']),
                'notes' => $this->nullable($data['notes'] ?? null),
                'activity_date' => $activityDate,
                'status' => $status->value,
                'next_follow_up_at' => $nextFollowUp,
            ]);

            return $activity->refresh()->load($this->relations());
        });
    }

    public function delete(RetentionActivity $activity): void
    {
        $activity->delete();
    }

    /**
     * Susun payload aktivitas retensi untuk halaman Inertia.
     *
     * @return array<string, mixed>
     */
    public function payload(RetentionActivity $activity): array
    {
        $company = $activity->company;
        $project = $activity->project;
        $nextFollowUp = $activity->next_follow_up_at;
        $needsFollowUp = $activity->status === RetentionStatus::TindakLanjut;

        return [
            'id' => $activity->id,
            'company_id' => $activity->company_id,
            'company' => $company ? [
                'id' => $company->id,
                'name' => $company->name,
                'status' => $company->status?->value,
                'status_label' => $company->status?->label(),
                'show_url' => route('clients.show', $company),
            ] : null,
            'project_id' => $activity->project_id,
            'project' => $project ? [
                'id' => $project->id,
                'name' => $project->name,
                'show_url' => route('projects.show', $project),
            ] : null,
            'activity_type' => $activity->activity_type->value,
            'activity_type_label' => $activity->activity_type->label(),
            'title' => $activity->title,
            'notes' => $activity->notes,
            'activity_date' => $activity->activity_date?->toDateString(),
            'status' => $activity->status->value,
            'status_label' => $activity->status->label(),
            'next_follow_up_at' => $nextFollowUp?->toDateString(),
            'is_overdue' => $needsFollowUp && $nextFollowUp !== null && $nextFollowUp->lt(today()),
            'is_due_today' => $needsFollowUp && $nextFollowUp !== null && $nextFollowUp->equalTo(today()),
            'handled_by' => $activity->handledBy?->name,
            'created_at' => $activity->created_at?->toIso8601String(),
            'update_url' => route('retentions.update', $activity),
            'delete_url' => route('retentions.destroy', $activity),
        ];
    }

    /**
     * Pilihan klien berstatus Retensi beserta proyeknya untuk form dan filter.
     *
     * @return array<int, array<string, mixed>>
     */
    public function companyOptions(): array
    {
        return Company::query()
            ->where('status', CompanyStatus::Retensi->value)
            ->with([
                'projects' => fn ($query) => $query
                    ->orderByDesc('created_at')
                    ->select('id', 'company_id', 'name', 'created_at'),
            ])
            ->orderBy('name')
            ->get(['id', 'name', 'status'])
            ->map(fn (Company $company) => $this->companyOption($company))
            ->values()
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    public function companyOption(Company $company): array
    {
        $projects = $company->relationLoaded('projects')
            ? $company->projects
            : $company->projects()->orderByDesc('created_at')->get(['id', 'company_id', 'name', 'created_at']);

        return [
            'id' => $company->id,
            'name' => $company->name,
            'status' => $company->status->value,
            'status_label' => $company->status->label(),
            'projects' => $projects
                ->sortByDesc(fn (Project $project) => $project->created_at?->timestamp ?? $project->id)
                ->values()
                ->map(fn (Project $project) => [
                    'id' => $project->id,
                    'name' => $project->name,
                ])
                ->all(),
        ];
    }

    /**
     * @throws ValidationException
     */
    private function ensureRetensi(Company $company): void
    {
        if ($company->status !== CompanyStatus::Retensi) {
            throw ValidationException::withMessages([
                'company_id' => __('messages.retention_company_not_retensi'),
            ]);
        }
    }

    /**
     * @throws ValidationException
     */
    private function resolveProject(Company $company, mixed $projectId): ?int
    {
        if (blank($projectId)) {
            return null;
        }

        $project = Project::query()->find((int) $projectId);

        if ($project === null || $project->company_id !== $company->id) {
            throw ValidationException::withMessages([
                'project_id' => __('messages.retention_project_company_mismatch'),
            ]);
        }

        return $project->id;
    }

    /**
     * @return array{0: string, 1: ?string, 2: RetentionStatus}
     *
     * @throws ValidationException
     */
    private function resolveDates(array $data): array
    {
        $activityDate = Carbon::parse($data['activity_date'])->startOfDay();
        $status = RetentionStatus::from($data['status']);
        $nextFollowUp = filled($data['next_follow_up_at'] ?? null)
            ? Carbon::parse($data['next_follow_up_at'])->startOfDay()
            : null;

        if ($status->requiresFollowUpDate() && $nextFollowUp === null) {
            throw ValidationException::withMessages([
                'next_follow_up_at' => __('messages.retention_next_follow_up_required'),
            ]);
        }

        if ($nextFollowUp !== null && $nextFollowUp->lt($activityDate)) {
            throw ValidationException::withMessages([
                'next_follow_up_at' => __('validation.after_or_equal', [
                    'attribute' => 'next follow up at',
                    'date' => $activityDate->toDateString(),
                ]),
            ]);
        }

        return [$activityDate->toDateString(), $nextFollowUp?->toDateString(), $status];
    }

    /**
     * @return array<int, string>
     */
    private function relations(): array
    {
        return ['company', 'project', 'handledBy'];
    }

    private function nullable(?string $value): ?string
    {
        return filled($value) ? trim($value) : null;
    }
}
