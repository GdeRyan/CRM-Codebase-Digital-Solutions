<?php

namespace App\Services;

use App\Models\ComplexityRate;
use App\Models\FeatureRule;
use App\Models\Project;
use App\Models\ProjectFeature;
use App\Models\ProjectFeatureLog;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Service fitur proyek, aturan fitur, dan riwayat perubahannya.
 */
class ProjectFeatureService
{
    public function create(Project $project, array $data, User $user): ProjectFeature
    {
        return DB::transaction(function () use ($project, $data, $user): ProjectFeature {
            $rate = ComplexityRate::query()->findOrFail($data['complexity_rate_id']);
            $cost = filled($data['feature_cost'] ?? null)
                ? $data['feature_cost']
                : $rate->default_cost;

            $feature = $project->features()->create([
                'complexity_rate_id' => $rate->id,
                'name' => trim($data['name']),
                'feature_cost' => $cost,
                'description' => $this->nullable($data['description'] ?? null),
                'priority' => $data['priority'],
                'change_origin' => $data['change_origin'],
                'status' => $data['status'],
            ]);

            $this->syncRules($feature, $data['rules'] ?? []);
            $feature->refresh()->load(['complexityRate', 'rules', 'logs']);

            $this->writeLog(
                $feature,
                null,
                null,
                (float) $feature->feature_cost,
                $user,
                $data['follow_up_id'] ?? null,
            );

            return $feature;
        });
    }

    public function update(ProjectFeature $feature, array $data, User $user): ProjectFeature
    {
        return DB::transaction(function () use ($feature, $data, $user): ProjectFeature {
            $locked = ProjectFeature::query()->lockForUpdate()->findOrFail($feature->getKey());
            $locked->load(['complexityRate', 'rules']);
            $oldValue = $this->describe($locked);
            $oldCost = (float) $locked->feature_cost;

            $rate = ComplexityRate::query()->findOrFail($data['complexity_rate_id']);
            $cost = filled($data['feature_cost'] ?? null)
                ? $data['feature_cost']
                : $rate->default_cost;

            $locked->update([
                'complexity_rate_id' => $rate->id,
                'name' => trim($data['name']),
                'feature_cost' => $cost,
                'description' => $this->nullable($data['description'] ?? null),
                'priority' => $data['priority'],
                'change_origin' => $data['change_origin'],
                'status' => $data['status'],
            ]);

            if (array_key_exists('rules', $data)) {
                $this->syncRules($locked, $data['rules'] ?? []);
            }

            $locked->refresh()->load(['complexityRate', 'rules', 'logs']);

            $this->writeLog(
                $locked,
                $oldValue,
                $oldCost,
                (float) $locked->feature_cost,
                $user,
                $data['follow_up_id'] ?? null,
            );

            return $locked;
        });
    }

    public function delete(ProjectFeature $feature): void
    {
        DB::transaction(function () use ($feature): void {
            $feature->rules()->delete();
            $feature->delete();
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function payload(ProjectFeature $feature): array
    {
        $rate = $feature->complexityRate;

        return [
            'id' => $feature->id,
            'project_id' => $feature->project_id,
            'name' => $feature->name,
            'description' => $feature->description,
            'complexity_rate_id' => $feature->complexity_rate_id,
            'complexity_rate' => $rate ? [
                'id' => $rate->id,
                'level_name' => $rate->level_name,
                'label' => __('enums.complexity_level.'.$rate->level_name),
                'default_cost' => (float) $rate->default_cost,
            ] : null,
            'feature_cost' => (float) $feature->feature_cost,
            'priority' => $feature->priority->value,
            'priority_label' => $feature->priority->label(),
            'change_origin' => $feature->change_origin->value,
            'change_origin_label' => $feature->change_origin->label(),
            'status' => $feature->status->value,
            'status_label' => $feature->status->label(),
            'rules' => $feature->rules->map(fn (FeatureRule $rule) => [
                'id' => $rule->id,
                'rule_title' => $rule->rule_title,
                'rule_detail' => $rule->rule_detail,
                'is_active' => $rule->is_active,
            ])->values()->all(),
            'created_at' => $feature->created_at?->toIso8601String(),
            'update_url' => route('project-features.update', $feature),
            'delete_url' => route('project-features.destroy', $feature),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function logPayload(ProjectFeatureLog $log): array
    {
        return [
            'id' => $log->id,
            'feature' => $log->feature?->name,
            'old_value' => $log->old_value,
            'new_value' => $log->new_value,
            'old_cost' => $log->old_cost !== null ? (float) $log->old_cost : null,
            'new_cost' => $log->new_cost !== null ? (float) $log->new_cost : null,
            'changed_by' => $log->changedBy?->name,
            'changed_at' => $log->changed_at?->toIso8601String(),
        ];
    }

    private function syncRules(ProjectFeature $feature, array $rules): void
    {
        $feature->rules()->delete();

        foreach ($rules as $rule) {
            $title = trim((string) ($rule['rule_title'] ?? ''));
            $detail = trim((string) ($rule['rule_detail'] ?? ''));

            if ($title === '' && $detail === '') {
                continue;
            }

            $feature->rules()->create([
                'rule_title' => $title,
                'rule_detail' => $detail,
                'is_active' => (bool) ($rule['is_active'] ?? true),
            ]);
        }
    }

    private function writeLog(
        ProjectFeature $feature,
        ?string $oldValue,
        ?float $oldCost,
        float $newCost,
        User $user,
        mixed $followUpId = null,
    ): void {
        $feature->loadMissing(['complexityRate', 'rules']);

        ProjectFeatureLog::create([
            'feature_id' => $feature->id,
            'follow_up_id' => filled($followUpId) ? (int) $followUpId : null,
            'old_value' => $oldValue,
            'new_value' => $this->describe($feature),
            'old_cost' => $oldCost,
            'new_cost' => $newCost,
            'changed_by' => $user->id,
            'changed_at' => now(),
        ]);
    }

    private function describe(ProjectFeature $feature): string
    {
        $level = $feature->complexityRate
            ? __('enums.complexity_level.'.$feature->complexityRate->level_name)
            : '-';

        return sprintf(
            '%s | %s | %s | %s | %s | %d aturan',
            $feature->name,
            $level,
            number_format((float) $feature->feature_cost, 0, ',', '.'),
            $feature->priority->label(),
            $feature->status->label(),
            $feature->rules->count(),
        );
    }

    private function nullable(?string $value): ?string
    {
        return filled($value) ? trim($value) : null;
    }
}
