<?php

namespace App\Enums;

/**
 * Status aktivitas retensi.
 */
enum RetentionStatus: string
{
    case Selesai = 'selesai';
    case TindakLanjut = 'tindak_lanjut';

    public function label(): string
    {
        return __('enums.retention_status.'.$this->value);
    }

    public function requiresFollowUpDate(): bool
    {
        return $this === self::TindakLanjut;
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
