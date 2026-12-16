<?php

namespace App\Services;

use App\Models\Company;
use App\Models\CompanyPic;
use Illuminate\Support\Facades\DB;

/**
 * Service ini mengatur PIC perusahaan.
 * Hanya satu PIC utama aktif per perusahaan.
 */
class CompanyPicService
{
    public function __construct(
        private readonly PhoneNormalizer $phones,
        private readonly CompanyNormalizer $normalizer,
    ) {}

    public function create(Company $company, array $data): CompanyPic
    {
        return DB::transaction(function () use ($company, $data): CompanyPic {
            $hasOtherActive = CompanyPic::query()
                ->where('company_id', $company->id)
                ->where('is_active', true)
                ->exists();

            $isActive = (bool) ($data['is_active'] ?? true);
            $isPrimary = ((bool) ($data['is_primary'] ?? false) || ! $hasOtherActive) && $isActive;

            if ($isPrimary) {
                $company->pics()->update(['is_primary' => false]);
            }

            return $company->pics()->create(
                $this->attributes($data, $isActive, $isPrimary),
            );
        });
    }

    public function update(CompanyPic $pic, array $data): CompanyPic
    {
        return DB::transaction(function () use ($pic, $data): CompanyPic {
            $wasPrimary = $pic->is_primary;

            $otherActiveExists = CompanyPic::query()
                ->where('company_id', $pic->company_id)
                ->where('id', '!=', $pic->id)
                ->where('is_active', true)
                ->exists();

            $isActive = array_key_exists('is_active', $data)
                ? (bool) $data['is_active']
                : $pic->is_active;

            $isPrimary = array_key_exists('is_primary', $data)
                ? (bool) $data['is_primary']
                : $pic->is_primary;

            // Perusahaan dengan PIC aktif tetap punya satu PIC utama.
            if (! $otherActiveExists && $isActive) {
                $isPrimary = true;
            }

            if (! $isActive) {
                $isPrimary = false;
            }

            if ($isPrimary) {
                CompanyPic::query()
                    ->where('company_id', $pic->company_id)
                    ->where('id', '!=', $pic->id)
                    ->update(['is_primary' => false]);
            }

            $pic->update($this->attributes($data, $isActive, $isPrimary));

            if ($wasPrimary && ! $isPrimary) {
                $this->promoteNext($pic);
            }

            return $pic->refresh();
        });
    }

    public function markPrimary(CompanyPic $pic): CompanyPic
    {
        return DB::transaction(function () use ($pic): CompanyPic {
            CompanyPic::query()
                ->where('company_id', $pic->company_id)
                ->update(['is_primary' => false]);

            $pic->update(['is_primary' => true, 'is_active' => true]);

            return $pic->refresh();
        });
    }

    public function delete(CompanyPic $pic): void
    {
        DB::transaction(function () use ($pic): void {
            $wasPrimary = $pic->is_primary;

            $pic->delete();

            if ($wasPrimary) {
                $next = CompanyPic::query()
                    ->where('company_id', $pic->company_id)
                    ->where('is_active', true)
                    ->orderBy('id')
                    ->first();

                if ($next !== null) {
                    CompanyPic::query()
                        ->where('company_id', $pic->company_id)
                        ->update(['is_primary' => false]);

                    $next->update(['is_primary' => true]);
                }
            }
        });
    }

    private function promoteNext(CompanyPic $pic): void
    {
        $next = CompanyPic::query()
            ->where('company_id', $pic->company_id)
            ->where('id', '!=', $pic->id)
            ->where('is_active', true)
            ->orderBy('id')
            ->first();

        if ($next === null) {
            return;
        }

        CompanyPic::query()
            ->where('company_id', $pic->company_id)
            ->where('id', '!=', $next->id)
            ->update(['is_primary' => false]);

        $next->update(['is_primary' => true]);
    }

    /**
     * @return array<string, mixed>
     */
    private function attributes(array $data, bool $isActive, bool $isPrimary): array
    {
        $phone = $this->phones->normalize($data['phone'] ?? null);

        return [
            'name' => trim($data['name']),
            'position' => trim($data['position']),
            'phone' => $phone,
            'normalized_phone' => $phone,
            'email' => $this->normalizer->email($data['email'] ?? null),
            'is_primary' => $isPrimary,
            'is_active' => $isActive,
        ];
    }
}
