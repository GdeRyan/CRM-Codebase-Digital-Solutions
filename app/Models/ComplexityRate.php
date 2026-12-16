<?php

namespace App\Models;

use Database\Factories\ComplexityRateFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Model master tingkat kompleksitas fitur.
 */
#[Fillable(['level_name', 'default_cost', 'is_active'])]
class ComplexityRate extends Model
{
    /** @use HasFactory<ComplexityRateFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'default_cost' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function features(): HasMany
    {
        return $this->hasMany(ProjectFeature::class);
    }
}
