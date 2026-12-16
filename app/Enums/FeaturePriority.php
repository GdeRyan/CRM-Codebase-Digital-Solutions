<?php

namespace App\Enums;

/**
 * Prioritas fitur proyek.
 */
enum FeaturePriority: string
{
    case Mvp = 'mvp';
    case Tinggi = 'tinggi';
    case Sedang = 'sedang';
    case Rendah = 'rendah';

    public function label(): string
    {
        return __('enums.feature_priority.'.$this->value);
    }

    /**
     * @return array<int, array<string, string>>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $priority) => ['value' => $priority->value, 'label' => $priority->label()],
            self::cases(),
        );
    }
}
