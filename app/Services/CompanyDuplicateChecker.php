<?php

namespace App\Services;

use App\Models\Company;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/**
 * Service ini mencari data perusahaan duplikat.
 * Duplikat nama wajib diganti dengan nama lain.
 */
class CompanyDuplicateChecker
{
    public function __construct(
        private readonly CompanyNormalizer $normalizer,
    ) {}

    /**
     * Cari perusahaan yang mirip.
     *
     * @return Collection<int, Company>
     */
    public function find(array $data, ?Company $ignore = null): Collection
    {
        $name = $this->normalizer->name($data['name'] ?? '');
        $phone = $this->normalizer->phone($data['phone'] ?? null);
        $email = $this->normalizer->email($data['email'] ?? null);

        if ($name === '' && $phone === null && $email === null) {
            return collect();
        }

        $query = Company::query();

        if ($ignore !== null) {
            $query->where('id', '!=', $ignore->getKey());
        }

        $query->where(function (Builder $query) use ($name, $phone, $email): void {
            if ($name !== '') {
                $query->orWhere('normalized_name', $name);
            }

            if ($phone !== null) {
                $query->orWhere('normalized_phone', $phone);
            }

            if ($email !== null) {
                $query->orWhere('email', $email);
            }
        });

        return $query
            ->limit(5)
            ->get(['id', 'name', 'normalized_name', 'phone', 'normalized_phone', 'email']);
    }

    /**
     * Pastikan data tidak duplikat.
     * Tidak ada opsi bypass; pengguna harus memakai nama lain atau memperbaiki data.
     *
     * @throws ValidationException
     */
    public function ensureUnique(array $data, ?Company $ignore = null): void
    {
        $duplicates = $this->find($data, $ignore);

        if ($duplicates->isEmpty()) {
            return;
        }

        $name = $this->normalizer->name($data['name'] ?? '');
        $phone = $this->normalizer->phone($data['phone'] ?? null);
        $email = $this->normalizer->email($data['email'] ?? null);

        $errors = [];

        $nameDuplicate = $duplicates->first(
            fn (Company $company) => $company->normalized_name === $name,
        );

        if ($nameDuplicate !== null) {
            $errors['name'] = __('messages.duplicate_company_name', [
                'name' => $nameDuplicate->name,
            ]);
        }

        $phoneDuplicate = $phone !== null
            ? $duplicates->first(fn (Company $company) => $company->normalized_phone === $phone)
            : null;

        if ($phoneDuplicate !== null) {
            $errors['phone'] = __('messages.duplicate_company_phone', [
                'name' => $phoneDuplicate->name,
            ]);
        }

        $emailDuplicate = $email !== null
            ? $duplicates->first(fn (Company $company) => $company->email === $email)
            : null;

        if ($emailDuplicate !== null) {
            $errors['email'] = __('messages.duplicate_company_email', [
                'name' => $emailDuplicate->name,
            ]);
        }

        if ($errors === []) {
            $errors['name'] = __('messages.duplicate_company_found');
        }

        throw ValidationException::withMessages($errors);
    }
}
