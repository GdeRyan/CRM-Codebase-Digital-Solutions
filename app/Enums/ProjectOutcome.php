<?php

namespace App\Enums;

/**
 * Keputusan akhir proyek (deal, lost, atau batal).
 */
enum ProjectOutcome: string
{
    case Deal = 'deal';
    case Lost = 'lost';
    case Batal = 'batal';

    public function label(): string
    {
        return __('enums.project_outcome.'.$this->value);
    }

    /**
     * Pilihan hasil akhir untuk form.
     *
     * @return array<int, array<string, string>>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $outcome) => [
                'value' => $outcome->value,
                'label' => $outcome->label(),
            ],
            self::cases(),
        );
    }
}
