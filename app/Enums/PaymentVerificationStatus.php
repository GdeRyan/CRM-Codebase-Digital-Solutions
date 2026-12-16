<?php

namespace App\Enums;

/**
 * Status verifikasi pembayaran.
 */
enum PaymentVerificationStatus: string
{
    case Pending = 'pending';
    case Terverifikasi = 'terverifikasi';
    case Ditolak = 'ditolak';

    public function label(): string
    {
        return __('enums.payment_verification_status.'.$this->value);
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
