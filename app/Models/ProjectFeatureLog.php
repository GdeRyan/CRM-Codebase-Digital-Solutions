<?php

namespace App\Models;

use App\Models\Concerns\BelongsToDataset;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Model riwayat perubahan fitur proyek.
 */
#[Fillable([
    'feature_id',
    'follow_up_id',
    'old_value',
    'new_value',
    'old_cost',
    'new_cost',
    'changed_by',
    'changed_at',
    'is_demo',
])]
class ProjectFeatureLog extends Model
{
    use BelongsToDataset;

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'old_cost' => 'decimal:2',
            'new_cost' => 'decimal:2',
            'changed_at' => 'datetime',
            'is_demo' => 'boolean',
        ];
    }

    public function feature(): BelongsTo
    {
        return $this->belongsTo(ProjectFeature::class, 'feature_id')->withTrashed();
    }

    public function followUp(): BelongsTo
    {
        return $this->belongsTo(FollowUp::class, 'follow_up_id');
    }

    public function changedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
