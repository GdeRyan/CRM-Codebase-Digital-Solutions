<?php

namespace App\Enums;

/**
 * Status pengerjaan fitur proyek.
 */
enum FeatureStatus: string
{
    case Pending = 'pending';
    case Pengerjaan = 'pengerjaan';
    case Selesai = 'selesai';
    case Revisi = 'revisi';

    public function label(): string
    {
        return __('enums.feature_status.'.$this->value);
    }

    /**
     * @return array<int, array<string, string>>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $status) => ['value' => $status->value, 'label' => $status->label()],
            self::cases(),
        );
    }
}
