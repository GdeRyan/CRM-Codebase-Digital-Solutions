<?php

namespace App\Models;

use App\Models\Concerns\BelongsToDataset;
use Database\Factories\CompanyPicFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Model ini mewakili PIC atau penanggung jawab perusahaan.
 * Hanya satu PIC utama per perusahaan.
 */
#[Fillable([
    'company_id',
    'name',
    'position',
    'phone',
    'normalized_phone',
    'email',
    'is_primary',
    'is_active',
    'is_demo',
])]
class CompanyPic extends Model
{
    /** @use HasFactory<CompanyPicFactory> */
    use BelongsToDataset, HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return [
            'is_primary' => 'boolean',
            'is_active' => 'boolean',
            'is_demo' => 'boolean',
            'deleted_at' => 'datetime',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function scopePrimary(Builder $query): Builder
    {
        return $query->where('is_primary', true);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
