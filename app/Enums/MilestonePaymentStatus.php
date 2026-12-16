<?php

namespace App\Enums;

/**
 * Status pembayaran milestone.
 */
enum MilestonePaymentStatus: string
{
    case Pending = 'pending';
    case Ditagih = 'ditagih';
    case Lunas = 'lunas';

    public function label(): string
    {
        return __('enums.milestone_payment_status.'.$this->value);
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
