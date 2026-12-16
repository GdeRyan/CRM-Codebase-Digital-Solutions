<?php

namespace App\Enums;

/**
 * Topik follow-up/meeting.
 */
enum FollowUpTopic: string
{
    case Negosiasi = 'negosiasi';
    case Perbaikan = 'perbaikan';
    case Penambahan = 'penambahan';
    case RevisiProyek = 'revisi_proyek';
    case Proposal = 'proposal';

    public function label(): string
    {
        return __('enums.follow_up_topic.'.$this->value);
    }

    /**
     * @return array<int, array<string, string>>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $topic) => ['value' => $topic->value, 'label' => $topic->label()],
            self::cases(),
        );
    }
}
