<?php

namespace App\Enums;

/**
 * Asal perubahan fitur proyek.
 */
enum FeatureChangeOrigin: string
{
    case Awal = 'awal';
    case Penambahan = 'penambahan';
    case Revisi = 'revisi';

    public function label(): string
    {
        return __('enums.feature_change_origin.'.$this->value);
    }

    /**
     * @return array<int, array<string, string>>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $origin) => ['value' => $origin->value, 'label' => $origin->label()],
            self::cases(),
        );
    }
}
