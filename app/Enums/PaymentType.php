<?php

namespace App\Enums;

/**
 * Jenis pembayaran termin.
 */
enum PaymentType: string
{
    case Dp = 'dp';
    case Termin = 'termin';
    case Pelunasan = 'pelunasan';

    public function label(): string
    {
        return __('enums.payment_type.'.$this->value);
    }

    /**
     * @return array<int, array<string, string>>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $type) => ['value' => $type->value, 'label' => $type->label()],
            self::cases(),
        );
    }
}
