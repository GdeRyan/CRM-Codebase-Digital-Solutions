<?php

namespace App\Enums;

/**
 * Status siklus hidup perusahaan klien.
 * Kualifikasi dan negosiasi menyatu di dalam Follow Up.
 */
enum CompanyStatus: string
{
    case Baru = 'baru';
    case FollowUp = 'follow_up';
    case Proposal = 'proposal';
    case Aktif = 'aktif';
    case Retensi = 'retensi';

    public function label(): string
    {
        return __('enums.company_status.'.$this->value);
    }

    /**
     * Urutan status pipeline.
     */
    public function position(): int
    {
        return match ($this) {
            self::Baru => 1,
            self::FollowUp => 2,
            self::Proposal => 3,
            self::Aktif => 4,
            self::Retensi => 5,
        };
    }

    /**
     * Apakah target adalah satu langkah maju berurutan.
     */
    public function isNextStep(self $target): bool
    {
        return $target->position() === $this->position() + 1;
    }

    /**
     * Apakah status berada sebelum Proposal.
     */
    public function isBeforeProposal(): bool
    {
        return $this->position() < self::Proposal->position();
    }

    /**
     * Pilihan status untuk form dan filter.
     *
     * @return array<int, array<string, string>>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $status) => [
                'value' => $status->value,
                'label' => $status->label(),
            ],
            self::cases(),
        );
    }
}
