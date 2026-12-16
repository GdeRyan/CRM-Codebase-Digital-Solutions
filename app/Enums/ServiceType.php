<?php

namespace App\Enums;

/**
 * Tipe layanan proyek.
 */
enum ServiceType: string
{
    case Website = 'website';
    case MobileApps = 'mobile_apps';
    case LandingPage = 'landing_page';
    case Dashboard = 'dashboard';
    case Other = 'other';

    public function label(): string
    {
        return __('enums.service_type.'.$this->value);
    }

    /**
     * Pilihan tipe layanan untuk form dan filter.
     *
     * @return array<int, array<string, string>>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $type) => [
                'value' => $type->value,
                'label' => $type->label(),
            ],
            self::cases(),
        );
    }
}
