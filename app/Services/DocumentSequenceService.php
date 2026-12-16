<?php

namespace App\Services;

use App\Models\DocumentSequence;
use Illuminate\Support\Facades\DB;

/**
 * Service ini membuat nomor dokumen berurutan per tipe dan tahun.
 */
class DocumentSequenceService
{
    public function next(string $documentType, ?string $prefix = null): string
    {
        return DB::transaction(function () use ($documentType, $prefix): string {
            $period = now()->format('Y');

            $sequence = DocumentSequence::query()
                ->where('document_type', $documentType)
                ->where('period', $period)
                ->lockForUpdate()
                ->first();

            if ($sequence === null) {
                $sequence = DocumentSequence::create([
                    'document_type' => $documentType,
                    'period' => $period,
                    'last_number' => 1,
                ]);
            } else {
                $sequence->increment('last_number');
                $sequence->refresh();
            }

            $number = str_pad((string) $sequence->last_number, 4, '0', STR_PAD_LEFT);
            $prefix = $prefix ?? strtoupper($documentType);

            return "{$prefix}/{$period}/{$number}";
        });
    }
}
