<?php

namespace App\Services;

use App\Models\ComplexityRate;

/**
 * Service master tingkat kompleksitas fitur.
 */
class ComplexityRateService
{
    public function update(ComplexityRate $rate, array $data): ComplexityRate
    {
        $rate->update([
            'default_cost' => $data['default_cost'],
            'is_active' => array_key_exists('is_active', $data)
                ? (bool) $data['is_active']
                : $rate->is_active,
        ]);

        return $rate->refresh();
    }

    /**
     * @return array<string, mixed>
     */
    public function payload(ComplexityRate $rate): array
    {
        return [
            'id' => $rate->id,
            'level_name' => $rate->level_name,
            'label' => __('enums.complexity_level.'.$rate->level_name),
            'default_cost' => (float) $rate->default_cost,
            'is_active' => $rate->is_active,
            'update_url' => route('settings.complexity-rates.update', $rate),
        ];
    }
}
