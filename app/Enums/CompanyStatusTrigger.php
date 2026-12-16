<?php

namespace App\Enums;

/**
 * Sumber pemicu perubahan status perusahaan.
 */
enum CompanyStatusTrigger: string
{
    case InitialCreate = 'initial_create';
    case ProjectCreated = 'project_created';
    case ProposalSent = 'proposal_sent';
    case Manual = 'manual';
    case PaymentVerified = 'payment_verified';
    case ContractCompleted = 'contract_completed';

    public function label(): string
    {
        return __('enums.company_status_trigger.'.$this->value);
    }
}
