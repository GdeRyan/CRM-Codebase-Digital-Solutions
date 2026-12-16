<?php

namespace App\Enums;

/**
 * Status dokumen proposal.
 */
enum ProposalStatus: string
{
    case Draft = 'draft';
    case Sent = 'sent';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Revision = 'revision';

    public function label(): string
    {
        return __('enums.proposal_status.'.$this->value);
    }

    /**
     * Status yang wajib menyertakan catatan revisi/alasan.
     */
    public function requiresNotes(): bool
    {
        return in_array($this, [self::Revision, self::Rejected], true);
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
