<?php

namespace App\Models;

use App\Enums\ProposalStatus;
use App\Models\Concerns\BelongsToDataset;
use Database\Factories\ProposalFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Model ini mewakili dokumen proposal dan versinya.
 */
#[Fillable([
    'project_id',
    'follow_up_id',
    'version_label',
    'file_url',
    'revision_notes',
    'snapshot_total_cost',
    'status',
    'is_approved',
    'uploaded_by',
    'is_demo',
])]
class Proposal extends Model
{
    /** @use HasFactory<ProposalFactory> */
    use BelongsToDataset, HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return [
            'snapshot_total_cost' => 'decimal:2',
            'status' => ProposalStatus::class,
            'is_approved' => 'boolean',
            'is_demo' => 'boolean',
            'deleted_at' => 'datetime',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function followUp(): BelongsTo
    {
        return $this->belongsTo(FollowUp::class, 'follow_up_id')->withTrashed();
    }

    public function uploadedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
