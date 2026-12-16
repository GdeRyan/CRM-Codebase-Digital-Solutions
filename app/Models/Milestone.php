<?php

namespace App\Models;

use App\Enums\MilestonePaymentStatus;
use App\Enums\MilestoneWorkStatus;
use App\Models\Concerns\BelongsToDataset;
use Database\Factories\MilestoneFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Model ini mewakili milestone proyek.
 */
#[Fillable([
    'project_id',
    'contract_id',
    'sequence_no',
    'title',
    'due_date',
    'work_status',
    'termin_amount',
    'payment_status',
    'is_demo',
])]
class Milestone extends Model
{
    /** @use HasFactory<MilestoneFactory> */
    use BelongsToDataset, HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return [
            'due_date' => 'date',
            'work_status' => MilestoneWorkStatus::class,
            'termin_amount' => 'decimal:2',
            'payment_status' => MilestonePaymentStatus::class,
            'is_demo' => 'boolean',
            'deleted_at' => 'datetime',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function contract(): BelongsTo
    {
        return $this->belongsTo(Contract::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }
}
