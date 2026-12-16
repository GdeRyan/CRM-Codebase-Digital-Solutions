<?php

namespace App\Enums;

/**
 * Arah terjadinya follow-up: klien menghubungi (inbound) atau tim menjadwalkan (outbound).
 */
enum FollowUpTriggerMode: string
{
    case Inbound = 'inbound';
    case Outbound = 'outbound';

    public function label(): string
    {
        return __('enums.follow_up_trigger_mode.'.$this->value);
    }

    /**
     * @return array<int, array<string, string>>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $mode) => ['value' => $mode->value, 'label' => $mode->label()],
            self::cases(),
        );
    }
}
