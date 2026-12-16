<?php

namespace App\Models;

use App\Enums\FeatureChangeOrigin;
use App\Enums\FeaturePriority;
use App\Enums\FeatureStatus;
use App\Models\Concerns\BelongsToDataset;
use Database\Factories\ProjectFeatureFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Model fitur proyek dengan estimasi biaya.
 */
#[Fillable([
    'project_id',
    'complexity_rate_id',
    'name',
    'feature_cost',
    'description',
    'priority',
    'change_origin',
    'status',
    'is_demo',
])]
class ProjectFeature extends Model
{
    /** @use HasFactory<ProjectFeatureFactory> */
    use BelongsToDataset, HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return [
            'feature_cost' => 'decimal:2',
            'priority' => FeaturePriority::class,
            'change_origin' => FeatureChangeOrigin::class,
            'status' => FeatureStatus::class,
            'is_demo' => 'boolean',
            'deleted_at' => 'datetime',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function complexityRate(): BelongsTo
    {
        return $this->belongsTo(ComplexityRate::class);
    }

    public function rules(): HasMany
    {
        return $this->hasMany(FeatureRule::class, 'feature_id')->orderBy('id');
    }

    public function logs(): HasMany
    {
        return $this->hasMany(ProjectFeatureLog::class, 'feature_id')
            ->orderByDesc('changed_at')
            ->orderByDesc('id');
    }
}
