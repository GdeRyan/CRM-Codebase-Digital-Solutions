<?php

namespace App\Services;

/**
 * Service ini menormalkan nomor telepon.
 * Nomor Indonesia diubah ke format 62.
 */
class PhoneNormalizer
{
    /**
     * Normalkan nomor telepon.
     */
    public function normalize(?string $phone): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone);

        if ($digits === '') {
            return null;
        }

        if (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        } elseif (str_starts_with($digits, '8')) {
            $digits = '62'.$digits;
        } elseif (! str_starts_with($digits, '62')) {
            $digits = '62'.$digits;
        }

        return $digits;
    }
}
