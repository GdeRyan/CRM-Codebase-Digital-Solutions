<?php

namespace App\Enums;

/**
 * Status pengerjaan milestone.
 */
enum MilestoneWorkStatus: string
{
    case BelumMulai = 'belum_mulai';
    case Dikerjakan = 'dikerjakan';
    case Selesai = 'selesai';

    public function label(): string
    {
        return __('enums.milestone_work_status.'.$this->value);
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
