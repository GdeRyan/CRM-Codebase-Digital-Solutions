<?php

namespace App\Enums;

/**
 * Kategori template pesan WhatsApp.
 */
enum WhatsAppTemplateCategory: string
{
    case General = 'general';
    case FollowUp = 'follow_up';
    case Proposal = 'proposal';
    case Contract = 'contract';
    case Payment = 'payment';
    case Retention = 'retention';

    public function label(): string
    {
        return __('enums.whatsapp_template_category.'.$this->value);
    }

    /**
     * @return array<int, array<string, string>>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $category) => ['value' => $category->value, 'label' => $category->label()],
            self::cases(),
        );
    }
}
