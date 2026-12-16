<?php

namespace App\Services;

use App\Models\Company;
use App\Models\FollowUp;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Service ini mengatur aktivitas follow-up/meeting.
 */
class FollowUpService
{
    public function create(array $data, User $user): FollowUp
    {
        return DB::transaction(function () use ($data, $user): FollowUp {
            // Lock perusahaan agar nomor urut follow-up tidak bentrok.
            Company::query()->lockForUpdate()->findOrFail($data['company_id']);

            $projectId = filled($data['project_id'] ?? null) ? (int) $data['project_id'] : null;
            $companyId = (int) $data['company_id'];

            $stageNo = ((int) FollowUp::query()
                ->where('company_id', $companyId)
                ->when(
                    $projectId !== null,
                    fn ($query) => $query->where('project_id', $projectId),
                    fn ($query) => $query->whereNull('project_id'),
                )
                ->max('stage_no')) + 1;

            $followUp = FollowUp::create([
                'company_id' => $companyId,
                'project_id' => $projectId,
                'handled_by' => $user->id,
                'pic_id' => filled($data['pic_id'] ?? null) ? (int) $data['pic_id'] : null,
                'stage_no' => $stageNo,
                'trigger_mode' => $data['trigger_mode'],
                'topic_type' => $data['topic_type'],
                'scheduled_at' => Carbon::parse($data['scheduled_at']),
                'status' => $data['status'],
                'summary_notes' => $this->nullable($data['summary_notes'] ?? null),
                'next_follow_up_at' => filled($data['next_follow_up_at'] ?? null)
                    ? Carbon::parse($data['next_follow_up_at'])
                    : null,
                'is_project_updated' => (bool) ($data['is_project_updated'] ?? false),
            ]);

            return $followUp->load(['company', 'project', 'handledBy', 'pic']);
        });
    }

    public function update(FollowUp $followUp, array $data): FollowUp
    {
        return DB::transaction(function () use ($followUp, $data): FollowUp {
            $followUp->update([
                'company_id' => (int) $data['company_id'],
                'project_id' => filled($data['project_id'] ?? null) ? (int) $data['project_id'] : null,
                'pic_id' => filled($data['pic_id'] ?? null) ? (int) $data['pic_id'] : null,
                'trigger_mode' => $data['trigger_mode'],
                'topic_type' => $data['topic_type'],
                'scheduled_at' => Carbon::parse($data['scheduled_at']),
                'status' => $data['status'],
                'summary_notes' => $this->nullable($data['summary_notes'] ?? null),
                'next_follow_up_at' => filled($data['next_follow_up_at'] ?? null)
                    ? Carbon::parse($data['next_follow_up_at'])
                    : null,
                'is_project_updated' => (bool) ($data['is_project_updated'] ?? false),
            ]);

            return $followUp->refresh()->load(['company', 'project', 'handledBy', 'pic']);
        });
    }

    public function delete(FollowUp $followUp): void
    {
        $followUp->delete();
    }

    /**
     * Susun payload follow-up untuk halaman Inertia.
     *
     * @return array<string, mixed>
     */
    public function payload(FollowUp $followUp): array
    {
        $company = $followUp->company;
        $project = $followUp->project;

        return [
            'id' => $followUp->id,
            'company_id' => $followUp->company_id,
            'company' => [
                'id' => $company?->id,
                'name' => $company?->name,
                'status' => $company?->status?->value,
                'status_label' => $company?->status?->label(),
            ],
            'project_id' => $followUp->project_id,
            'project' => $project ? [
                'id' => $project->id,
                'name' => $project->name,
                'show_url' => route('projects.show', $project),
            ] : null,
            'handled_by' => $followUp->handledBy?->name,
            'pic_id' => $followUp->pic_id,
            'pic' => $followUp->pic ? [
                'id' => $followUp->pic->id,
                'name' => $followUp->pic->name,
                'phone' => $followUp->pic->phone,
            ] : null,
            'stage_no' => $followUp->stage_no,
            'trigger_mode' => $followUp->trigger_mode->value,
            'trigger_mode_label' => $followUp->trigger_mode->label(),
            'topic_type' => $followUp->topic_type->value,
            'topic_type_label' => $followUp->topic_type->label(),
            'scheduled_at' => $followUp->scheduled_at?->toIso8601String(),
            'status' => $followUp->status->value,
            'status_label' => $followUp->status->label(),
            'summary_notes' => $followUp->summary_notes,
            'next_follow_up_at' => $followUp->next_follow_up_at?->toIso8601String(),
            'is_project_updated' => $followUp->is_project_updated,
            'update_url' => route('follow-ups.update', $followUp),
            'delete_url' => route('follow-ups.destroy', $followUp),
            'company_url' => $company ? route('clients.show', $company) : null,
        ];
    }

    private function nullable(?string $value): ?string
    {
        return filled($value) ? trim($value) : null;
    }
}
