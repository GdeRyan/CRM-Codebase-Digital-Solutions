<?php

namespace App\Models;

use App\Enums\ProjectOutcome;
use App\Enums\ServiceType;
use App\Models\Concerns\BelongsToDataset;
use Database\Factories\ProjectFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Model ini mewakili proyek perusahaan.
 * Status pipeline ada di perusahaan; proyek menyimpan keputusan akhir.
 */
#[Fillable([
    'company_id',
    'name',
    'description',
    'service_type',
    'deadline',
    'problem_solved',
    'required_features',
    'business_rules',
    'final_outcome',
    'outcome_reason',
    'decided_at',
    'is_demo',
    'created_by',
    'updated_by',
])]
class Project extends Model
{
    /** @use HasFactory<ProjectFactory> */
    use BelongsToDataset, HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return [
            'service_type' => ServiceType::class,
            'deadline' => 'date',
            'final_outcome' => ProjectOutcome::class,
            'decided_at' => 'datetime',
            'is_demo' => 'boolean',
            'deleted_at' => 'datetime',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function followUps(): HasMany
    {
        return $this->hasMany(FollowUp::class);
    }

    public function proposals(): HasMany
    {
        return $this->hasMany(Proposal::class);
    }

    public function contracts(): HasMany
    {
        return $this->hasMany(Contract::class);
    }

    public function milestones(): HasMany
    {
        return $this->hasMany(Milestone::class)->orderBy('sequence_no');
    }

    public function features(): HasMany
    {
        return $this->hasMany(ProjectFeature::class)->orderBy('id');
    }
}
