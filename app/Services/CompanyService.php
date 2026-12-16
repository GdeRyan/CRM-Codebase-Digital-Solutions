<?php

namespace App\Services;

use App\Enums\CompanyStatus;
use App\Enums\CompanyStatusTrigger;
use App\Models\Company;
use App\Models\CompanyStatusLog;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Service ini mengatur data perusahaan.
 * Klien baru hanya membuat perusahaan, PIC utama, dan log status awal.
 */
class CompanyService
{
    public function __construct(
        private readonly CompanyNormalizer $normalizer,
        private readonly CompanyDuplicateChecker $duplicates,
    ) {}

    /**
     * Buat perusahaan baru beserta PIC utama dan log status awal.
     */
    public function create(array $data, User $user): Company
    {
        return DB::transaction(function () use ($data, $user): Company {
            $this->duplicates->ensureUnique($data);

            $company = Company::create($this->companyAttributes($data, $user, true));

            $company->pics()->create([
                'name' => trim($data['pic_name']),
                'position' => trim($data['pic_position']),
                'phone' => $this->normalizer->phone($data['pic_phone']),
                'normalized_phone' => $this->normalizer->phone($data['pic_phone']),
                'email' => $this->normalizer->email($data['pic_email']),
                'is_primary' => true,
                'is_active' => true,
            ]);

            $this->writeStatusLog(
                $company,
                null,
                CompanyStatus::Baru,
                CompanyStatusTrigger::InitialCreate,
                $user,
            );

            return $company->load(['primaryPic', 'source', 'statusLogs']);
        });
    }

    /**
     * Perbarui data perusahaan.
     */
    public function update(Company $company, array $data, User $user): Company
    {
        return DB::transaction(function () use ($company, $data, $user): Company {
            $this->duplicates->ensureUnique($data, $company);

            $company->update($this->companyAttributes($data, $user, false));

            return $company->refresh();
        });
    }

    /**
     * Hapus perusahaan dengan soft delete.
     */
    public function delete(Company $company): void
    {
        DB::transaction(function () use ($company): void {
            $company->projects()->delete();
            $company->pics()->delete();
            $company->statusLogs()->delete();
            $company->delete();
        });
    }

    /**
     * Ubah status perusahaan dan catat log perubahan.
     */
    public function transitionStatus(
        Company $company,
        CompanyStatus $target,
        CompanyStatusTrigger $trigger,
        ?User $user = null,
        ?string $reason = null,
    ): Company {
        return DB::transaction(function () use ($company, $target, $trigger, $user, $reason): Company {
            $locked = Company::query()->lockForUpdate()->findOrFail($company->getKey());
            $current = $locked->status;

            if ($current === $target) {
                return $locked;
            }

            $attributes = ['status' => $target->value];

            if ($user !== null) {
                $attributes['updated_by'] = $user->id;
            }

            $locked->update($attributes);

            $this->writeStatusLog($locked, $current, $target, $trigger, $user, $reason);

            return $locked->refresh();
        });
    }

    /**
     * @return array<string, mixed>
     */
    private function companyAttributes(array $data, User $user, bool $creating): array
    {
        $phone = $this->normalizer->phone($data['phone'] ?? null);

        $attributes = [
            'name' => trim($data['name']),
            'normalized_name' => $this->normalizer->name($data['name']),
            'sector' => trim($data['sector']),
            'address' => trim($data['address']),
            'website' => $this->nullable($data['website'] ?? null),
            'phone' => $phone,
            'normalized_phone' => $phone,
            'email' => $this->normalizer->email($data['email'] ?? null),
            'source_id' => $data['source_id'],
            'updated_by' => $user->id,
        ];

        if ($creating) {
            $attributes['status'] = CompanyStatus::Baru->value;
            $attributes['created_by'] = $user->id;
        }

        return $attributes;
    }

    private function writeStatusLog(
        Company $company,
        ?CompanyStatus $from,
        CompanyStatus $to,
        CompanyStatusTrigger $trigger,
        ?User $user,
        ?string $reason = null,
    ): void {
        CompanyStatusLog::create([
            'company_id' => $company->id,
            'from_status' => $from?->value,
            'to_status' => $to->value,
            'trigger_source' => $trigger->value,
            'reason' => $this->nullable($reason),
            'changed_by' => $user?->id,
            'changed_at' => now(),
        ]);
    }

    private function nullable(?string $value): ?string
    {
        return filled($value) ? trim($value) : null;
    }
}
