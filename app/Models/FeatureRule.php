<?php

namespace App\Models;

use App\Models\Concerns\BelongsToDataset;
use Database\Factories\FeatureRuleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Model aturan bisnis per fitur.
 */
#[Fillable([
    'feature_id',
    'rule_title',
    'rule_detail',
    'is_active',
    'is_demo',
])]
class FeatureRule extends Model
{
    /** @use HasFactory<FeatureRuleFactory> */
    use BelongsToDataset, HasFactory;

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'is_demo' => 'boolean',
        ];
    }

    public function feature(): BelongsTo
    {
        return $this->belongsTo(ProjectFeature::class, 'feature_id');
    }
}
