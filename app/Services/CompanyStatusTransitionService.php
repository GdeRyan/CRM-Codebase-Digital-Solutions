<?php

namespace App\Services;

use App\Enums\CompanyStatus;
use App\Enums\CompanyStatusTrigger;
use App\Models\Company;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Service ini menjaga aturan perpindahan status pipeline klien.
 * Maju satu langkah tanpa alasan; mundur atau lompat status wajib alasan minimal 10 karakter.
 */
class CompanyStatusTransitionService
{
    public function __construct(
        private readonly CompanyService $companies,
    ) {}

    /**
     * @throws ValidationException
     */
    public function transition(
        Company $company,
        CompanyStatus $target,
        ?string $reason,
        User $user,
    ): Company {
        return DB::transaction(function () use ($company, $target, $reason, $user): Company {
            $locked = Company::query()->lockForUpdate()->findOrFail($company->getKey());
            $current = $locked->status;
            $reason = trim((string) $reason);

            if ($current === $target) {
                throw ValidationException::withMessages([
                    'status' => __('messages.status_same'),
                ]);
            }

            if (! $current->isNextStep($target) && mb_strlen($reason) < 10) {
                throw ValidationException::withMessages([
                    'reason' => __('messages.status_reason_required'),
                ]);
            }

            return $this->companies->transitionStatus(
                $locked,
                $target,
                CompanyStatusTrigger::Manual,
                $user,
                $reason !== '' ? $reason : null,
            );
        });
    }
}
