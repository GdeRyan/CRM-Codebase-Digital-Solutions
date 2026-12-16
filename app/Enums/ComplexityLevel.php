<?php

namespace App\Enums;

/**
 * Tingkat kompleksitas fitur.
 */
enum ComplexityLevel: string
{
    case Ringan = 'ringan';
    case Sedang = 'sedang';
    case Kompleks = 'kompleks';
    case SangatKompleks = 'sangat_kompleks';

    public function label(): string
    {
        return __('enums.complexity_level.'.$this->value);
    }

    /**
     * @return array<int, array<string, string>>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $level) => ['value' => $level->value, 'label' => $level->label()],
            self::cases(),
        );
    }
}
