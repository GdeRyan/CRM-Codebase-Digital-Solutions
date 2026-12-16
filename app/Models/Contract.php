<?php

namespace App\Models;

use App\Enums\ContractStatus;
use App\Models\Concerns\BelongsToDataset;
use Database\Factories\ContractFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Model ini mewakili kontrak/SPK proyek.
 */
#[Fillable([
    'company_id',
    'project_id',
    'contract_number',
    'base_contract_value',
    'contract_file_url',
    'signed_file_url',
    'status',
    'is_approved_signed',
    'approved_by_name',
    'signed_at',
    'is_demo',
])]
class Contract extends Model
{
    /** @use HasFactory<ContractFactory> */
    use BelongsToDataset, HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return [
            'base_contract_value' => 'decimal:2',
            'status' => ContractStatus::class,
            'is_approved_signed' => 'boolean',
            'signed_at' => 'datetime',
            'is_demo' => 'boolean',
            'deleted_at' => 'datetime',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function milestones(): HasMany
    {
        return $this->hasMany(Milestone::class)->orderBy('sequence_no');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class)->orderByDesc('created_at');
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class)->latest('issue_date')->latest('id');
    }
}
