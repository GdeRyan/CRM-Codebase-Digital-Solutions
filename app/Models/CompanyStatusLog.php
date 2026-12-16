<?php

namespace App\Models;

use App\Enums\CompanyStatus;
use App\Enums\CompanyStatusTrigger;
use App\Models\Concerns\BelongsToDataset;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Model ini mencatat perubahan status perusahaan.
 * Log tidak diubah setelah dibuat.
 */
#[Fillable([
    'company_id',
    'from_status',
    'to_status',
    'trigger_source',
    'reason',
    'changed_by',
    'changed_at',
    'is_demo',
])]
class CompanyStatusLog extends Model
{
    use BelongsToDataset;

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'from_status' => CompanyStatus::class,
            'to_status' => CompanyStatus::class,
            'trigger_source' => CompanyStatusTrigger::class,
            'changed_at' => 'datetime',
            'is_demo' => 'boolean',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function changedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
