<?php

namespace App\Enums;

/**
 * Status pelaksanaan follow-up.
 */
enum FollowUpStatus: string
{
    case Pending = 'pending';
    case Done = 'done';
    case Fail = 'fail';

    public function label(): string
    {
        return __('enums.follow_up_status.'.$this->value);
    }

    public function isClosed(): bool
    {
        return $this !== self::Pending;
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
