<?php

namespace App\Services;

use Illuminate\Support\Str;

/**
 * Service ini menormalkan data perusahaan.
 * Normalisasi dipakai untuk cek duplikat.
 */
class CompanyNormalizer
{
    /**
     * Phone normalizer dipakai bersama.
     */
    public function __construct(
        private readonly PhoneNormalizer $phones,
    ) {}

    /**
     * Normalkan nama perusahaan.
     */
    public function name(string $name): string
    {
        return Str::of($name)
            ->lower()
            ->ascii()
            ->replaceMatches('/[^a-z0-9 ]/', ' ')
            ->squish()
            ->toString();
    }

    /**
     * Normalkan nomor perusahaan.
     */
    public function phone(?string $phone): ?string
    {
        return $this->phones->normalize($phone);
    }

    /**
     * Normalkan email perusahaan.
     */
    public function email(?string $email): ?string
    {
        $email = trim((string) $email);

        return $email !== '' ? Str::lower($email) : null;
    }
}
