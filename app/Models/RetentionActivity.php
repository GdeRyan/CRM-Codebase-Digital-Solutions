<?php

namespace App\Models;

use App\Enums\RetentionActivityType;
use App\Enums\RetentionStatus;
use App\Models\Concerns\BelongsToDataset;
use Database\Factories\RetentionActivityFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Model aktivitas retensi dan monitoring pasca-proyek.
 */
#[Fillable([
    'company_id',
    'project_id',
    'handled_by',
    'activity_type',
    'title',
    'notes',
    'activity_date',
    'status',
    'next_follow_up_at',
    'is_demo',
])]
class RetentionActivity extends Model
{
    /** @use HasFactory<RetentionActivityFactory> */
    use BelongsToDataset, HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return [
            'activity_type' => RetentionActivityType::class,
            'activity_date' => 'date',
            'status' => RetentionStatus::class,
            'next_follow_up_at' => 'date',
            'is_demo' => 'boolean',
            'deleted_at' => 'datetime',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class)->withTrashed();
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class)->withTrashed();
    }

    public function handledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }

    public function scopeNeedsFollowUp(Builder $query): Builder
    {
        return $query->where('status', RetentionStatus::TindakLanjut->value);
    }

    public function scopeOverdue(Builder $query): Builder
    {
        return $this->scopeNeedsFollowUp($query)
            ->whereNotNull('next_follow_up_at')
            ->whereDate('next_follow_up_at', '<', today());
    }
}
