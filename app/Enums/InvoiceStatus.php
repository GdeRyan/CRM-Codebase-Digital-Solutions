<?php

namespace App\Enums;

/**
 * Status dokumen invoice.
 */
enum InvoiceStatus: string
{
    case Draft = 'draft';
    case Terkirim = 'terkirim';
    case JatuhTempo = 'jatuh_tempo';
    case Lunas = 'lunas';

    public function label(): string
    {
        return __('enums.invoice_status.'.$this->value);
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
