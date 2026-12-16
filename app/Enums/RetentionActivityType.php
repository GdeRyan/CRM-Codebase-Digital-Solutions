<?php

namespace App\Enums;

/**
 * Jenis aktivitas retensi dan monitoring pasca-proyek.
 */
enum RetentionActivityType: string
{
    case Maintenance = 'maintenance';
    case CheckIn = 'check_in';
    case BugFix = 'bug_fix';
    case Monitoring = 'monitoring';
    case Other = 'other';

    public function label(): string
    {
        return __('enums.retention_activity_type.'.$this->value);
    }

    /**
     * @return array<int, array<string, string>>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $type) => ['value' => $type->value, 'label' => $type->label()],
            self::cases(),
        );
    }
}
