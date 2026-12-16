<?php

namespace App\Enums;

/**
 * Status kontrak/SPK proyek.
 */
enum ContractStatus: string
{
    case Draft = 'draft';
    case Pending = 'pending';
    case Aktif = 'aktif';
    case Selesai = 'selesai';

    public function label(): string
    {
        return __('enums.contract_status.'.$this->value);
    }

    public function requiresSignedDocument(): bool
    {
        return in_array($this, [self::Aktif, self::Selesai], true);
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
